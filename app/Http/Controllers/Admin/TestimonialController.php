<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTestimonialRequest;
use App\Http\Requests\Admin\UpdateTestimonialRequest;
use App\Models\Testimonial;
use App\Services\Testimonial\TestimonialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    public function __construct(private readonly TestimonialService $service) {}

    public function index(): View
    {
        $this->authorize('viewAny', Testimonial::class);

        $testimonials = Testimonial::withTrashed()
            ->with('translations', 'esTranslation')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.testimonials.index', compact('testimonials'));
    }

    public function create(): View
    {
        $this->authorize('create', Testimonial::class);

        return view('admin.testimonials.create');
    }

    public function store(StoreTestimonialRequest $request): RedirectResponse
    {
        $this->service->store($request->validated(), $request->user());

        return redirect()
            ->route('admin.testimonials.index')
            ->with('success', 'Testimonio creado correctamente.');
    }

    public function edit(Testimonial $testimonial): View
    {
        $this->authorize('update', $testimonial);

        $testimonial->load('translations', 'esTranslation', 'avatar');

        return view('admin.testimonials.edit', compact('testimonial'));
    }

    public function update(UpdateTestimonialRequest $request, Testimonial $testimonial): RedirectResponse
    {
        $this->service->update($testimonial, $request->validated(), $request->user());

        return redirect()
            ->route('admin.testimonials.index')
            ->with('success', 'Testimonio actualizado correctamente.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('delete', $testimonial);

        $this->service->delete($testimonial, request()->user());

        return redirect()
            ->route('admin.testimonials.index')
            ->with('success', 'Testimonio eliminado correctamente.');
    }

    public function publish(Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('publish', $testimonial);

        $this->service->publish($testimonial, request()->user());

        return back()->with('success', 'Testimonio publicado correctamente.');
    }

    public function archive(Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('archive', $testimonial);

        $this->service->archive($testimonial, request()->user());

        return back()->with('success', 'Testimonio archivado correctamente.');
    }

    public function restore(int $id): RedirectResponse
    {
        $testimonial = Testimonial::withTrashed()->findOrFail($id);

        $this->authorize('restore', $testimonial);

        $this->service->restore($testimonial, request()->user());

        return redirect()
            ->route('admin.testimonials.index')
            ->with('success', 'Testimonio restaurado correctamente.');
    }
}
