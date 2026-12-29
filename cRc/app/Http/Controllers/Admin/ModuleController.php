<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Module\ModuleRequest;
use App\Models\ProductModule;
use App\Support\DeskPage;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

/** Admin-only. Module names are entered here, never hard-coded in the app. */
class ModuleController extends Controller
{
    public function index(): Response
    {
        return DeskPage::render('admin.modules.index', [
            'modules' => ProductModule::withCount('contacts')->orderBy('name')->get(),
        ]);
    }

    public function store(ModuleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        ProductModule::create($data);

        return redirect()->route('admin.modules.index')->with('status', "Module {$data['name']} added.");
    }

    public function update(ModuleRequest $request, ProductModule $module): RedirectResponse
    {
        $data = $request->validated();

        $module->update($data);

        return redirect()->route('admin.modules.index')->with('status', 'Module updated.');
    }
}
