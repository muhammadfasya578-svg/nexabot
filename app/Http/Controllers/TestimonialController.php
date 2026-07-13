<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTestimonialRequest;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;

class TestimonialController extends Controller
{
    /**
     * Store a new testimonial from the landing page form.
     */
    public function store(StoreTestimonialRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Handle file uploads
        if ($request->hasFile('company_logo')) {
            $data['company_logo'] = $request->file('company_logo')
                ->store('testimonials', 'public');
        }

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')
                ->store('testimonials', 'public');
        }

        $data['permission_show_logo']  = $request->boolean('permission_show_logo');
        $data['permission_show_photo'] = $request->boolean('permission_show_photo');
        $data['status'] = 'waiting';

        Testimonial::create($data);

        return redirect()
            ->to(url()->previous() . '#testimonials')
            ->with('testimonial_success', true);
    }
}
