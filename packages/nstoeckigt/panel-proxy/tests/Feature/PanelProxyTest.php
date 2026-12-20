<?php

/*
 * SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
 * SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception
 *
 * This file is part of nstoeckigt/froxlor-panel-proxy, an unofficial extension package for
 * froxlor maintained in the fork https://github.com/nstoeckigt/froxlor (not by the froxlor Team).
 *
 * This library is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version, with the froxlor
 * Extension Package Exception (see LICENSE-EXCEPTION).
 *
 * This library is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU
 * Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public
 * License along with this library. If not, see
 * <https://www.gnu.org/licenses/>.
 */

namespace Nstoeckigt\PanelProxy\Tests\Feature;

use Froxlor\Core\Events\Node\NodeCertificateRenewed;
use Froxlor\Core\Events\Node\NodeSetupSucceeded;
use Froxlor\Core\Jobs\Node\RemoveNodeFiles;
use Froxlor\Core\Jobs\Node\SetupNode;
use Froxlor\Core\Models\Node;
use Froxlor\Core\Models\User;
use Froxlor\Core\Services\Node\Setup\NodeServiceContext;
use Froxlor\Core\Services\Node\Setup\NodeServiceRegistry;
use Froxlor\Core\Services\Node\Setup\ServicePlan;
use Froxlor\Core\Services\Nodes;
use Froxlor\Core\Support\ManagedFiles;
use Froxlor\Core\Support\NodeCertificate;
use Froxlor\Core\Support\NodePorts;
use Froxlor\Core\Support\NodeRoles;
use Froxlor\Core\Support\Setting;
use Froxlor\Core\Testing\RecordingNodeAdapter;
use Illuminate\Support\Facades\Bus;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Nstoeckigt\PanelProxy\NodeServices\ApachePanelProxyProvider;
use Nstoeckigt\PanelProxy\NodeServices\NginxPanelProxyProvider;
use Nstoeckigt\PanelProxy\NodeServices\PanelProxyProvider;
use Nstoeckigt\PanelProxy\Providers\PanelProxyServiceProvider;
use Nstoeckigt\PanelProxy\Support\PanelProxy;
use Tests\TestCase;

class PanelProxyTest extends TestCase
{
    private Node $node;

    /** whether the test registered the role "web" (froxlor/web is not installed) */
    private bool $webRole = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (! in_array(RecordingNodeAdapter::class, Node::adapters(), true)) {
            Node::registerAdapter(RecordingNodeAdapter::class);
        }
        RecordingNodeAdapter::reset();
        if (! NodeRoles::exists('web')) {
            NodeRoles::register('web', 'Web server (test)', []);
            $this->webRole = true;
        }

        $this->node = Node::query()->create([
            'adapter' => RecordingNodeAdapter::class,
            'name' => 'Panel proxy node',
            'hostname' => 'Panel.Example.test',
            'username' => 'root',
            'sudo' => true,
            'properties' => ['os' => ['id' => 'debian', 'version_id' => '13', 'codename' => 'trixie']],
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->webRole) {
            NodeRoles::unregister('web');
        }

        parent::tearDown();
    }

    private function provider(string $class): PanelProxyProvider
    {
        return app(NodeServiceRegistry::class)->get(app($class)->key());
    }

    private function plan(string $class, array $overrides = []): ServicePlan
    {
        $provider = $this->provider($class);

        return $provider->plan(NodeServiceContext::forNode($this->node, $provider, $overrides));
    }

    /**
     * @return array<string, string> path => content of the managed files of the plan
     */
    private function files(ServicePlan $plan): array
    {
        $files = [];
        foreach ($plan->operations() as $operation) {
            if ($operation->type === 'config') {
                $files[$operation->payload()['path']] = $operation->payload()['content'];
            }
        }

        return $files;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function commands(ServicePlan $plan, string $type): array
    {
        $commands = [];
        foreach ($plan->operations() as $operation) {
            if ($operation->type === $type) {
                $commands[] = $operation->payload()['argv'];
            }
        }

        return $commands;
    }

    private function useProvider(string $class): void
    {
        $this->node->syncRoles([PanelProxy::ROLE]);
        $this->node->forceFill(['setup_selection' => [PanelProxy::ROLE => app($class)->key()]])->saveQuietly();
    }

    public function test_both_web_servers_are_offered_for_the_node_role(): void
    {
        $registry = app(NodeServiceRegistry::class);

        $this->assertTrue(NodeRoles::exists(PanelProxy::ROLE));
        $this->assertSame([PanelProxy::ROLE], NodeRoles::services(PanelProxy::ROLE));
        $this->assertTrue($registry->has('nstoeckigt/froxlor-panel-proxy:nginx'));
        $this->assertTrue($registry->has('nstoeckigt/froxlor-panel-proxy:apache'));
        $this->assertSame(PanelProxy::ROLE, $registry->get('nstoeckigt/froxlor-panel-proxy:apache')->role());
    }

    public function test_the_nginx_instance_is_separate_from_the_customer_webserver(): void
    {
        $plan = $this->plan(NginxPanelProxyProvider::class);
        $plan->assertValid();
        $files = $this->files($plan);

        $this->assertSame([
            '/etc/froxlor-panel-proxy-nginx.conf',
            '/etc/systemd/system/froxlor-panel-proxy-nginx.service',
            '/etc/froxlor-panel-proxy-nginx-prepare.sh',
        ], array_keys($files));
        foreach (array_keys($files) as $path) {
            $this->assertStringStartsNotWith('/etc/nginx/', $path);
        }

        $config = $files['/etc/froxlor-panel-proxy-nginx.conf'];
        // host name of the node by default, lower case
        $this->assertStringContainsString('server_name panel.example.test;', $config);
        $this->assertStringContainsString('listen 8080 default_server;', $config);
        $this->assertStringContainsString('listen 8043 ssl default_server;', $config);
        $this->assertStringContainsString('return 301 https://panel.example.test:8043$request_uri;', $config);
        $this->assertStringContainsString('proxy_pass http://127.0.0.1:8000;', $config);
        $this->assertStringContainsString('proxy_set_header X-Forwarded-Proto https;', $config);
        $this->assertStringContainsString('ssl_certificate /run/froxlor-panel-proxy-nginx/tls.crt;', $config);
        // nothing of the distribution's nginx configuration but the MIME types
        $this->assertSame(1, preg_match_all('~/etc/nginx/~', $config));
        $this->assertStringNotContainsString('{{', $config);
        $this->assertStringNotContainsString('SPDX', $config);

        $unit = $files['/etc/systemd/system/froxlor-panel-proxy-nginx.service'];
        $this->assertStringContainsString('ExecStart=/usr/sbin/nginx -c /etc/froxlor-panel-proxy-nginx.conf', $unit);
        $this->assertStringContainsString('ExecReload=/usr/sbin/nginx -c /etc/froxlor-panel-proxy-nginx.conf -s reload', $unit);

        $prepare = $files['/etc/froxlor-panel-proxy-nginx-prepare.sh'];
        $this->assertStringStartsWith('#!/bin/sh', $prepare);
        $this->assertStringContainsString('ln -sfn /etc/ssl/froxlor-node/fullchain.pem /run/froxlor-panel-proxy-nginx/tls.crt', $prepare);
        $this->assertStringContainsString('ln -sfn /etc/ssl/certs/ssl-cert-snakeoil.pem /run/froxlor-panel-proxy-nginx/tls.crt', $prepare);

        $this->assertContains(['/usr/sbin/nginx', '-t', '-q', '-c', '/etc/froxlor-panel-proxy-nginx.conf'], $this->commands($plan, 'validate'));
        $this->assertContains(['/usr/bin/systemctl', 'is-active', '--quiet', 'froxlor-panel-proxy-nginx.service'], $this->commands($plan, 'health'));

        $services = array_values(array_filter($plan->toArray(), fn (array $operation) => $operation['type'] === 'service'));
        $this->assertSame([['type' => 'service', 'name' => 'froxlor-panel-proxy-nginx.service', 'onChange' => 'reload']], $services);
        $packages = array_values(array_filter($plan->toArray(), fn (array $operation) => $operation['type'] === 'packages'));
        $this->assertSame(['nginx', 'ssl-cert'], $packages[0]['packages']);
    }

    public function test_the_nginx_of_a_web_node_is_never_touched(): void
    {
        $alone = json_encode($this->commands($this->plan(NginxPanelProxyProvider::class), 'validate'));
        $this->assertStringContainsString('disable --quiet nginx.service', $alone);

        $this->node->syncRoles(['web']);
        $web = json_encode($this->commands($this->plan(NginxPanelProxyProvider::class), 'validate'));
        $this->assertStringNotContainsString('nginx.service', $web);
    }

    public function test_the_apache_instance_runs_as_its_own_unit(): void
    {
        $plan = $this->plan(ApachePanelProxyProvider::class, [
            'hostname' => 'admin.example.test',
            'http_port' => 8081,
            'https_port' => 8444,
            'upstream' => 'https://10.0.0.5:8443/',
        ]);
        $plan->assertValid();
        $files = $this->files($plan);

        $config = $files['/etc/froxlor-panel-proxy-apache.conf'];
        $this->assertStringContainsString("Listen 8081\n", $config);
        $this->assertStringContainsString("Listen 8444 https\n", $config);
        $this->assertStringContainsString('ServerName admin.example.test', $config);
        $this->assertStringContainsString('Redirect permanent / https://admin.example.test:8444/', $config);
        $this->assertStringContainsString('ProxyPass / https://10.0.0.5:8443/ upgrade=websocket', $config);
        $this->assertStringContainsString('SSLProxyEngine on', $config);
        $this->assertStringContainsString('LoadModule proxy_http_module /usr/lib/apache2/modules/mod_proxy_http.so', $config);
        // nothing of the distribution's Apache configuration
        $this->assertDoesNotMatchRegularExpression('~^[^#\n]*/etc/apache2~m', $config);

        $unit = $files['/etc/systemd/system/froxlor-panel-proxy-apache.service'];
        $this->assertStringContainsString('ExecStart=/usr/sbin/apache2 -f /etc/froxlor-panel-proxy-apache.conf -k start', $unit);

        // the distribution's Apache would take the ports of nginx at the next boot
        $this->assertStringContainsString('disable --quiet apache2.service', json_encode($this->commands($plan, 'validate')));
        $packages = array_values(array_filter($plan->toArray(), fn (array $operation) => $operation['type'] === 'packages'));
        $this->assertSame(['apache2', 'ssl-cert'], $packages[0]['packages']);
    }

    public function test_http_is_proxied_when_the_redirect_is_off(): void
    {
        $config = $this->files($this->plan(NginxPanelProxyProvider::class, ['http_redirect' => false]))['/etc/froxlor-panel-proxy-nginx.conf'];

        $this->assertStringNotContainsString('return 301', $config);
        $this->assertSame(2, substr_count($config, 'proxy_pass http://127.0.0.1:8000;'));
        $this->assertStringContainsString('proxy_set_header X-Forwarded-Proto http;', $config);
    }

    public function test_invalid_values_are_refused_by_the_definitions(): void
    {
        $provider = $this->provider(NginxPanelProxyProvider::class);

        foreach ([
            ['hostname' => 'panel.example.test; include /etc/passwd'],
            ['upstream' => 'http://127.0.0.1:8000/path'],
            ['upstream' => 'unix:/run/panel.sock'],
            ['certificate_file' => '/etc/ssl/my cert.pem'],
            ['http_port' => 70000],
        ] as $values) {
            try {
                NodeServiceContext::forNode($this->node, $provider, $values);
                $this->fail('accepted '.json_encode($values));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_ports_of_the_customer_webserver_are_refused(): void
    {
        $this->node->syncRoles(['web']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Port 443 belongs to the customer webserver');
        $this->plan(NginxPanelProxyProvider::class, ['https_port' => 443]);
    }

    public function test_the_same_port_twice_and_a_loop_are_refused(): void
    {
        $provider = $this->provider(ApachePanelProxyProvider::class);
        $problems = PanelProxy::problems($this->node, $provider, [
            'http_port' => 8000, 'https_port' => 8000, 'upstream' => 'http://localhost:8000',
            'certificate_file' => '/etc/ssl/a/../b.pem', 'certificate_key_file' => '/etc/ssl/key.pem',
        ]);

        $this->assertCount(3, $problems);
        $this->assertStringContainsString('cannot both use port 8000', $problems[0]);
        $this->assertStringContainsString('port 8000 of this proxy itself', $problems[1]);
        $this->assertStringContainsString('must not contain ".."', $problems[2]);
    }

    public function test_directories_of_the_customer_webserver_are_never_shared(): void
    {
        // a vhost directory of froxlor/web that would contain the files of the panel
        Setting::setValueForModel($this->node, 'web.config_dir', '/etc', 'string');

        try {
            $this->plan(NginxPanelProxyProvider::class);
            $this->fail('the shared directory was accepted');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('/etc/froxlor-panel-proxy-nginx.conf lies in or contains /etc', $e->getMessage());
        }

        $this->assertTrue(PanelProxy::overlaps('/etc/nginx', '/etc/nginx/sites-enabled'));
        $this->assertFalse(PanelProxy::overlaps('/etc/ssl/froxlor', '/etc/ssl/froxlor-node'));
        $this->assertFalse(PanelProxy::overlaps('/etc/froxlor-panel-proxy-nginx.conf', '/etc/nginx'));
    }

    public function test_the_wizard_refuses_to_set_up_a_conflicting_proxy(): void
    {
        Bus::fake([SetupNode::class]);
        $admin = User::query()->where('email', config('dev.email'))->firstOrFail();

        Nodes::setRoles($this->node, [PanelProxy::ROLE]);
        Nodes::setServiceProviders($this->node, [PanelProxy::ROLE => 'nstoeckigt/froxlor-panel-proxy:apache']);
        Nodes::setServiceSettings($this->node, ['nstoeckigt/froxlor-panel-proxy:apache' => ['http_port' => 8043, 'https_port' => 8043]]);

        try {
            Nodes::applyServices($this->node, $admin);
            $this->fail('the conflicting settings were applied');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('cannot both use port 8043', json_encode($e->errors()));
        }
        Bus::assertNotDispatched(SetupNode::class);

        Nodes::setServiceSettings($this->node, ['nstoeckigt/froxlor-panel-proxy:apache' => ['http_port' => 8080, 'https_port' => 8043]]);
        Nodes::applyServices($this->node, $admin);
        $this->assertSame('nstoeckigt/froxlor-panel-proxy:apache', $this->node->fresh()->setup_selection[PanelProxy::ROLE]);
    }

    public function test_ports_and_certificate_names_follow_the_node(): void
    {
        $this->assertSame([], PanelProxy::ports($this->node));
        $this->assertSame([], PanelProxy::certificateNames($this->node));

        $this->useProvider(NginxPanelProxyProvider::class);

        $ports = NodePorts::for($this->node, null);
        $this->assertSame('8080', $ports['nstoeckigt/froxlor-panel-proxy:http']['ports']);
        $this->assertSame('8043', $ports['nstoeckigt/froxlor-panel-proxy:https']['ports']);
        $this->assertSame(NodePorts::ANYWHERE, $ports['nstoeckigt/froxlor-panel-proxy:https']['sources']);

        $this->assertSame(['panel.example.test'], PanelProxy::certificateNames($this->node));
        $this->assertContains('panel.example.test', NodeCertificate::names($this->node));
    }

    public function test_a_new_node_certificate_reloads_only_the_panel_instance(): void
    {
        $this->useProvider(ApachePanelProxyProvider::class);

        event(new NodeCertificateRenewed($this->node));

        $this->assertSame(["systemctl reload 'froxlor-panel-proxy-apache.service'"], RecordingNodeAdapter::$commands);
    }

    public function test_the_integrity_check_reports_overlaps_found_later(): void
    {
        $this->useProvider(NginxPanelProxyProvider::class);
        $this->assertSame([], array_filter(PanelProxyServiceProvider::integrityProblems(), fn (string $problem) => str_contains($problem, 'lies in')));

        Setting::setValueForModel($this->node, 'web.log_dir', '/run', 'string');
        $problems = implode("\n", PanelProxyServiceProvider::integrityProblems());
        $this->assertStringContainsString('Node "Panel proxy node": /run/froxlor-panel-proxy-nginx lies in or contains /run', $problems);
    }

    public function test_the_written_files_are_tracked_for_the_drift_check(): void
    {
        $this->useProvider(ApachePanelProxyProvider::class);

        event(new NodeSetupSucceeded($this->node));

        $tracked = array_column(ManagedFiles::list($this->node), 'part', 'path');
        $this->assertSame([
            '/etc/froxlor-panel-proxy-apache-prepare.sh' => PanelProxy::ROLE,
            '/etc/froxlor-panel-proxy-apache.conf' => PanelProxy::ROLE,
            '/etc/systemd/system/froxlor-panel-proxy-apache.service' => PanelProxy::ROLE,
        ], $tracked);
    }

    public function test_uninstall_with_purge_removes_the_instances(): void
    {
        Bus::fake([RemoveNodeFiles::class]);
        $this->useProvider(NginxPanelProxyProvider::class);
        $provider = app()->getProvider(PanelProxyServiceProvider::class);

        event(new NodeSetupSucceeded($this->node));
        $provider->uninstalling(false);
        Bus::assertNotDispatched(RemoveNodeFiles::class);
        // froxlor stops managing the files, the node keeps them
        $this->assertSame([], ManagedFiles::list($this->node));

        $provider->uninstalling(true);
        $jobs = Bus::dispatched(RemoveNodeFiles::class, fn (RemoveNodeFiles $job) => $job->node->is($this->node));
        $this->assertCount(1, $jobs);
        $job = $jobs->first();
        $this->assertContains('/etc/froxlor-panel-proxy-nginx.conf', $job->paths);
        $this->assertContains('/etc/systemd/system/froxlor-panel-proxy-apache.service', $job->paths);
        $this->assertContains('/etc/systemd/system/multi-user.target.wants/froxlor-panel-proxy-nginx.service', $job->paths);
        // the files of the customer webserver are never on the list
        $this->assertSame([], array_values(array_filter($job->paths, fn (string $path) => str_starts_with($path, '/etc/nginx') || str_starts_with($path, '/etc/apache2'))));
        $this->assertSame($job->paths, RemoveNodeFiles::removable($job->paths));
        $this->assertStringContainsString('systemctl stop froxlor-panel-proxy-nginx.service froxlor-panel-proxy-apache.service', $job->commands[0]);
        $this->assertNotContains(PanelProxy::ROLE, $this->node->fresh()->roleKeys());
    }
}
