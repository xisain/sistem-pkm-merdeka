<?php

namespace App\Http\Controllers\OrgChart;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrgChart\StoreOrganizationChartRequest;
use App\Http\Requests\OrgChart\UpdateOrganizationChartRequest;
use App\Models\OrganizationChart;
use App\Services\OrgChart\OrgChartTemplateService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationChartController extends Controller
{
    public function __construct(
        private readonly OrgChartTemplateService $templateService,
    ) {}

    /**
     * Display the standalone organization chart generator workspace for admin, kapus, and kepala_tu.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $charts = OrganizationChart::query()
            ->latest('updated_at')
            ->get()
            ->map(fn (OrganizationChart $chart): array => $this->serializeChart($chart))
            ->values()
            ->all();

        $templates = $this->templateService->templates();

        $routePrefix = match ($user->role?->slug) {
            'admin' => 'admin',
            'kapus' => 'kepala-puskesmas',
            'kepala_tu' => 'kepala-tu',
            default => null,
        };

        $storeRoute = $routePrefix !== null ? "{$routePrefix}.org-chart.store" : 'org-chart.store';
        $updateBasePath = $routePrefix !== null ? "/{$routePrefix}/bagan-organisasi" : '/bagan-organisasi';

        return view('org-chart.index', [
            'charts' => $charts,
            'templates' => $templates,
            'endpoints' => [
                'store' => route($storeRoute),
                'updateBase' => url($updateBasePath),
            ],
        ]);
    }

    /**
     * Create a new organization chart from a template or custom/imported payload.
     */
    public function store(StoreOrganizationChartRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $template = filled($validated['template_key'] ?? null)
            ? $this->templateService->templateByKey((string) $validated['template_key'])
            : null;

        $nodes = isset($validated['nodes']) && is_array($validated['nodes']) && $validated['nodes'] !== []
            ? $this->templateService->normalizeNodes($validated['nodes'])
            : ($template['nodes'] ?? []);

        $chart = OrganizationChart::query()->create([
            'title' => trim((string) ($validated['title'] ?? $template['title'] ?? 'Bagan Organisasi Baru')),
            'subtitle' => isset($validated['subtitle'])
                ? trim((string) $validated['subtitle'])
                : ($template['subtitle'] ?? null),
            'orientation' => (string) ($validated['orientation'] ?? $template['orientation'] ?? 'vertical'),
            'theme' => (string) ($validated['theme'] ?? $template['theme'] ?? 'ttdk-teal'),
            'nodes' => $nodes,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Bagan organisasi berhasil dibuat.',
            'chart' => $this->serializeChart($chart),
        ], 201);
    }

    /**
     * Update an existing organization chart's metadata, layout, and nodes.
     */
    public function update(
        UpdateOrganizationChartRequest $request,
        OrganizationChart $organizationChart,
    ): JsonResponse {
        $validated = $request->validated();

        $organizationChart->update([
            'title' => trim((string) $validated['title']),
            'subtitle' => isset($validated['subtitle']) && trim((string) $validated['subtitle']) !== ''
                ? trim((string) $validated['subtitle'])
                : null,
            'orientation' => (string) $validated['orientation'],
            'theme' => (string) $validated['theme'],
            'nodes' => $this->templateService->normalizeNodes($validated['nodes']),
            'updated_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Bagan organisasi berhasil disimpan.',
            'chart' => $this->serializeChart($organizationChart->fresh()),
        ]);
    }

    /**
     * Duplicate an existing organization chart.
     */
    public function duplicate(
        Request $request,
        OrganizationChart $organizationChart,
    ): JsonResponse {
        abort_unless($request->user()?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $copy = OrganizationChart::query()->create([
            'title' => mb_substr($organizationChart->title.' (Salinan)', 0, 150),
            'subtitle' => $organizationChart->subtitle,
            'orientation' => $organizationChart->orientation,
            'theme' => $organizationChart->theme,
            'nodes' => $organizationChart->nodes ?? [],
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Bagan organisasi berhasil diduplikasi.',
            'chart' => $this->serializeChart($copy),
        ], 201);
    }

    /**
     * Delete an organization chart.
     */
    public function destroy(
        Request $request,
        OrganizationChart $organizationChart,
    ): JsonResponse {
        abort_unless($request->user()?->hasRole('admin', 'kapus', 'kepala_tu'), 403);

        $organizationChart->delete();

        return response()->json([
            'message' => 'Bagan organisasi berhasil dihapus.',
        ]);
    }

    /**
     * Serialize an organization chart model for the workspace UI.
     *
     * @return array<string, mixed>
     */
    private function serializeChart(OrganizationChart $chart): array
    {
        return [
            'id' => $chart->id,
            'title' => $chart->title,
            'subtitle' => $chart->subtitle ?? '',
            'orientation' => $chart->orientation,
            'theme' => $chart->theme,
            'nodes' => $chart->nodes ?? [],
            'updated_at' => $chart->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
        ];
    }
}
