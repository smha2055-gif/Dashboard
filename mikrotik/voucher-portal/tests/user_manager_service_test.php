<?php

require_once __DIR__ . '/../services/UserManagerService.php';

class StubRouterApi
{
    public array $calls = [];

    public function comm($command, $params = [])
    {
        $this->calls[] = [$command, $params];

        if ($command === '/user-manager/user/add') {
            return false;
        }

        return ['!done'];
    }
}

$service = (new ReflectionClass(UserManagerService::class))->newInstanceWithoutConstructor();
$reflection = new ReflectionProperty(UserManagerService::class, 'API');
$reflection->setAccessible(true);
$reflection->setValue($service, new StubRouterApi());

$result = $service->executeRouterCommand([
    '/user-manager/user/add',
    '/tool/user-manager/user/add'
], ['name' => 'demo']);

if (($result['ok'] ?? false) !== true || ($result['command'] ?? '') !== '/tool/user-manager/user/add') {
    fwrite(STDERR, "Fallback command execution test failed.\n");
    fwrite(STDERR, var_export($result, true) . "\n");
    exit(1);
}

fwrite(STDOUT, "Fallback command execution test passed.\n");
