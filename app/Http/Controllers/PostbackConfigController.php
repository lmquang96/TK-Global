<?php

namespace App\Http\Controllers;

use App\Http\Requests\Postback\StorePostbackConfigRequest;
use App\Http\Requests\Postback\UpdatePostbackConfigRequest;
use App\Services\Postback\PostbackConfigService;
use Illuminate\Support\Facades\Auth;

class PostbackConfigController extends Controller
{
    public function __construct(
        protected PostbackConfigService $service
    ) {}

    public function index()
    {
        $configs = $this->service->getList(
            Auth::id(),
            20
        );

        return view('content.postbacks.configs.index', compact(
            'configs'
        ));
    }

    public function create()
    {
        return view('content.postbacks.configs.create');
    }

    public function store(StorePostbackConfigRequest $request)
    {
        dd('???');
        $this->service->create(
            Auth::id(),
            $request->validated()
        );

        return redirect()
            ->route('content.postbacks.configs.index')
            ->with('success', 'Postback created successfully.');
    }

    public function edit(int $config)
    {
        $config = $this->service->getDetail(
            $config,
            Auth::id()
        );

        return view('content.postbacks.configs.edit', compact(
            'config'
        ));
    }

    public function update(
        UpdatePostbackConfigRequest $request,
        int $config
    ) {
        $this->service->update(
            $config,
            Auth::id(),
            $request->validated()
        );

        return redirect()
            ->route('content.postbacks.configs.index')
            ->with('success', 'Postback updated successfully.');
    }

    public function destroy(int $config)
    {
        $this->service->delete(
            $config,
            Auth::id()
        );

        return redirect()
            ->route('content.postbacks.configs.index')
            ->with('success', 'Postback deleted successfully.');
    }
}