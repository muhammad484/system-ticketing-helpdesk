<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StatusRequest;
use App\Models\Status;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StatusController extends Controller
{
    public function index(): View
    {
        return view('master.statuses.index', [
            'records' => Status::query()->withCount('tickets')->orderBy('id_status')->get(),
        ]);
    }

    public function store(StatusRequest $request): RedirectResponse
    {
        Status::create($request->modelData());

        return $this->done('Status berhasil ditambahkan.');
    }

    public function update(StatusRequest $request, Status $status): RedirectResponse
    {
        if ($status->isProtected()) {
            return $this->fail("Status {$status->status} adalah bagian dari alur tiket dan tidak dapat diubah.");
        }

        $status->update($request->modelData());

        return $this->done('Status berhasil diperbarui.');
    }

    public function destroy(Status $status): RedirectResponse
    {
        if ($status->isProtected()) {
            return $this->fail("Status {$status->status} adalah bagian dari alur tiket dan tidak dapat dihapus.");
        }

        if ($status->tickets()->exists()) {
            return $this->fail('Status tidak dapat dihapus karena masih dipakai tiket.');
        }

        $status->delete();

        return $this->done('Status berhasil dihapus.');
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('master.statuses.index')->with('success', $message);
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('master.statuses.index')->with('error', $message);
    }
}
