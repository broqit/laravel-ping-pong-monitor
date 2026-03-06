<?php

namespace App\Livewire\Admin;

use App\Jobs\RunServiceCheckJob;
use App\Models\Environment;
use App\Models\Service;
use App\Models\ServiceCheck;
use App\Models\ServiceGroup;
use App\Services\Monitor\CheckerFactory;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

class ServiceManager extends Component
{
    // Group form
    public bool $showGroupForm = false;
    public ?int $editingGroupId = null;

    #[Validate('required|string|max:100')]
    public string $groupName = '';

    #[Validate('nullable|string|max:500')]
    public string $groupDescription = '';

    #[Validate('nullable|string|max:50')]
    public string $groupIcon = 'server';

    // Service form
    public bool $showServiceForm = false;
    public ?int $editingServiceId = null;
    public ?int $serviceGroupId = null;

    #[Validate('required|string|max:100')]
    public string $serviceName = '';

    #[Validate('nullable|string|max:500')]
    public string $serviceDescription = '';

    // Check form
    public bool $showCheckForm = false;
    public ?int $editingCheckId = null;
    public ?int $checkServiceId = null;

    // Test connection result
    public ?array $testResult = null;
    public bool $testRunning = false;

    #[Validate('required|exists:environments,id')]
    public ?int $checkEnvironmentId = null;

    #[Validate('required|in:http,tcp,mysql,redis,elasticsearch,memcache,minio,meilisearch,sphinx,rabbitmq,postgres,smtp,remp')]
    public string $checkType = 'http';

    #[Validate('required|string|max:100')]
    public string $checkName = '';

    #[Validate('required|string|max:255')]
    public string $checkHost = '';

    #[Validate('nullable|integer|min:1|max:65535')]
    public ?int $checkPort = null;

    public array $checkConfig = [];

    #[Validate('boolean')]
    public bool $checkEnabled = true;

    public function updatedCheckType(): void   { $this->testResult = null; }
    public function updatedCheckHost(): void   { $this->testResult = null; }
    public function updatedCheckPort(): void   { $this->testResult = null; }
    public function updatedCheckConfig(): void { $this->testResult = null; }

    // Expanded state
    public array $expandedGroups = [];
    public array $expandedServices = [];

    #[Computed]
    public function groups(): \Illuminate\Database\Eloquent\Collection
    {
        return ServiceGroup::with(['services.checks.environment'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function environments(): \Illuminate\Database\Eloquent\Collection
    {
        return Environment::orderBy('sort_order')->orderBy('name')->get();
    }

    #[Computed]
    public function checkerTypes(): array
    {
        return CheckerFactory::types();
    }

    // --- Groups ---

    public function openGroupForm(?int $id = null): void
    {
        $this->resetGroupForm();
        $this->editingGroupId = $id;
        $this->showGroupForm = true;

        if ($id) {
            $group = ServiceGroup::findOrFail($id);
            $this->groupName = $group->name;
            $this->groupDescription = $group->description ?? '';
            $this->groupIcon = $group->icon ?? 'server';
        }
    }

    public function saveGroup(): void
    {
        $this->validateOnly('groupName');

        $data = [
            'name' => $this->groupName,
            'slug' => \Illuminate\Support\Str::slug($this->groupName),
            'description' => $this->groupDescription ?: null,
            'icon' => $this->groupIcon ?: 'server',
        ];

        if ($this->editingGroupId) {
            ServiceGroup::findOrFail($this->editingGroupId)->update($data);
        } else {
            ServiceGroup::create($data);
        }

        $this->resetGroupForm();
        unset($this->groups);
    }

    public function deleteGroup(int $id): void
    {
        ServiceGroup::findOrFail($id)->delete();
        unset($this->groups);
    }

    private function resetGroupForm(): void
    {
        $this->showGroupForm = false;
        $this->editingGroupId = null;
        $this->groupName = '';
        $this->groupDescription = '';
        $this->groupIcon = 'server';
    }

    // --- Services ---

    public function openServiceForm(int $groupId, ?int $serviceId = null): void
    {
        $this->resetServiceForm();
        $this->serviceGroupId = $groupId;
        $this->editingServiceId = $serviceId;
        $this->showServiceForm = true;

        if ($serviceId) {
            $service = Service::findOrFail($serviceId);
            $this->serviceName = $service->name;
            $this->serviceDescription = $service->description ?? '';
        }
    }

    public function saveService(): void
    {
        $this->validateOnly('serviceName');

        $data = [
            'service_group_id' => $this->serviceGroupId,
            'name' => $this->serviceName,
            'description' => $this->serviceDescription ?: null,
        ];

        if ($this->editingServiceId) {
            Service::findOrFail($this->editingServiceId)->update($data);
        } else {
            Service::create($data);
        }

        $this->resetServiceForm();
        unset($this->groups);
    }

    public function deleteService(int $id): void
    {
        Service::findOrFail($id)->delete();
        unset($this->groups);
    }

    private function resetServiceForm(): void
    {
        $this->showServiceForm = false;
        $this->editingServiceId = null;
        $this->serviceGroupId = null;
        $this->serviceName = '';
        $this->serviceDescription = '';
    }

    // --- Checks ---

    public function openCheckForm(int $serviceId, ?int $checkId = null): void
    {
        $this->resetCheckForm();
        $this->checkServiceId = $serviceId;
        $this->editingCheckId = $checkId;
        $this->showCheckForm = true;

        if ($checkId) {
            $check = ServiceCheck::findOrFail($checkId);
            $this->checkEnvironmentId = $check->environment_id;
            $this->checkType = $check->type;
            $this->checkName = $check->name;
            $this->checkHost = $check->host;
            $this->checkPort = $check->port;
            $this->checkConfig = $check->config ?? [];
            $this->checkEnabled = $check->is_enabled;
        }
    }

    public function saveCheck(): void
    {
        $this->validate([
            'checkEnvironmentId' => 'required|exists:environments,id',
            'checkType' => 'required|in:http,tcp,mysql,redis,elasticsearch,memcache,minio,meilisearch,sphinx,rabbitmq,postgres,smtp,remp',
            'checkName' => 'required|string|max:100',
            'checkHost' => 'required|string|max:255',
            'checkPort' => 'nullable|integer|min:1|max:65535',
        ]);

        $data = [
            'service_id' => $this->checkServiceId,
            'environment_id' => $this->checkEnvironmentId,
            'type' => $this->checkType,
            'name' => $this->checkName,
            'host' => $this->checkHost,
            'port' => $this->checkPort ?: null,
            'config' => $this->checkConfig ?: null,
            'is_enabled' => $this->checkEnabled,
        ];

        if ($this->editingCheckId) {
            $check = ServiceCheck::findOrFail($this->editingCheckId);
            $check->update($data);
        } else {
            $check = ServiceCheck::create($data);
        }

        RunServiceCheckJob::dispatchSync($check->id);

        $this->resetCheckForm();
        unset($this->groups);
    }

    public function deleteCheck(int $id): void
    {
        ServiceCheck::findOrFail($id)->delete();
        unset($this->groups);
    }

    public function toggleCheck(int $id): void
    {
        $check = ServiceCheck::findOrFail($id);
        $check->update(['is_enabled' => ! $check->is_enabled]);
        unset($this->groups);
    }

    public function testConnection(): void
    {
        $this->validate([
            'checkType' => 'required|in:http,tcp,mysql,redis,elasticsearch,memcache,minio,meilisearch,sphinx,rabbitmq,postgres,smtp,remp',
            'checkHost' => 'required|string|max:255',
            'checkPort' => 'nullable|integer|min:1|max:65535',
        ]);

        $this->testResult  = null;
        $this->testRunning = true;

        // Build a temporary (unsaved) ServiceCheck to pass to the checker
        $check = new ServiceCheck([
            'type'   => $this->checkType,
            'name'   => $this->checkName ?: 'test',
            'host'   => $this->checkHost,
            'port'   => $this->checkPort ?: null,
            'config' => $this->checkConfig ?: [],
        ]);

        try {
            $checker = CheckerFactory::make($this->checkType);
            $result  = $checker->check($check);

            $this->testResult = [
                'status'          => $result->status,
                'message'         => $result->message,
                'response_time_ms'=> $result->responseTimeMs,
            ];
        } catch (\Throwable $e) {
            $this->testResult = [
                'status'          => 'down',
                'message'         => $e->getMessage(),
                'response_time_ms'=> null,
            ];
        }

        $this->testRunning = false;
    }

    private function resetCheckForm(): void
    {
        $this->showCheckForm = false;
        $this->editingCheckId = null;
        $this->checkServiceId = null;
        $this->checkEnvironmentId = null;
        $this->checkType = 'http';
        $this->checkName = '';
        $this->checkHost = '';
        $this->checkPort = null;
        $this->checkConfig = [];
        $this->checkEnabled = true;
        $this->testResult  = null;
        $this->testRunning = false;
    }

    public function toggleGroup(int $id): void
    {
        if (in_array($id, $this->expandedGroups)) {
            $this->expandedGroups = array_filter($this->expandedGroups, fn ($v) => $v !== $id);
        } else {
            $this->expandedGroups[] = $id;
        }
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.admin.service-manager');
    }
}
