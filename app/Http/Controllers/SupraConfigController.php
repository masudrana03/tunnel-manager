<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\SupraServiceInterface;
use App\Http\Requests\UpdateDomainRequest;
use App\Http\Requests\UpdatePortRequest;
use Exception;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class SupraConfigController extends Controller
{
    public function __construct(
        private readonly SupraServiceInterface $supra,
    ) {}

    public function index(): Response
    {
        return Inertia::render('supra/config', [
            'config' => $this->supra->getConfig(),
        ]);
    }

    public function updateDomain(UpdateDomainRequest $request): RedirectResponse
    {
        try {
            $this->supra->setDomain($request->validated('domain'));

            return redirect()
                ->back()
                ->with('success', 'Domain updated successfully.');
        } catch (Exception $e) {
            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()]);
        }
    }

    public function updatePort(UpdatePortRequest $request): RedirectResponse
    {
        try {
            $this->supra->setPort($request->validated('port'));

            return redirect()
                ->back()
                ->with('success', 'Port updated successfully.');
        } catch (Exception $e) {
            return redirect()
                ->back()
                ->withErrors(['port' => $e->getMessage()]);
        }
    }
}
