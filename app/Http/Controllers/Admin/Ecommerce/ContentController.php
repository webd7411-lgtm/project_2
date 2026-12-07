<?php

namespace App\Http\Controllers\Admin\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcomBanner;
use App\Models\EcomGallery;
use App\Models\EcomSection;
use App\Models\EcomTestimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:settings.view')->only(['index']);
        $this->middleware('permission:settings.edit')->only([
            'bannerStore', 'bannerUpdate', 'bannerDestroy', 'sectionUpdate',
            'testimonialStore', 'testimonialUpdate', 'testimonialDestroy',
            'galleryStore', 'galleryDestroy',
        ]);
    }

    public function index()
    {
        $banners = EcomBanner::orderBy('sort_order')->orderBy('id')->get();
        $sections = EcomSection::orderBy('sort_order')->get();
        $testimonials = EcomTestimonial::orderBy('sort_order')->get();
        $gallery = EcomGallery::orderBy('sort_order')->get();

        return view('admin.ecommerce.content', compact('banners', 'sections', 'testimonials', 'gallery'));
    }

    public function bannerStore(Request $request)
    {
        $data = $this->validateBanner($request);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('ecommerce/banners', 'public');
        }
        if ($request->hasFile('mobile_image')) {
            $data['mobile_image'] = $request->file('mobile_image')->store('ecommerce/banners', 'public');
        }
        EcomBanner::create($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Banner created.');
    }

    public function bannerUpdate(Request $request, EcomBanner $banner)
    {
        $data = $this->validateBanner($request);
        foreach (['image', 'mobile_image'] as $field) {
            if ($request->hasFile($field)) {
                if ($banner->$field && Storage::disk('public')->exists($banner->$field)) {
                    Storage::disk('public')->delete($banner->$field);
                }
                $data[$field] = $request->file($field)->store('ecommerce/banners', 'public');
            }
        }
        $banner->update($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Banner updated.');
    }

    public function bannerDestroy(EcomBanner $banner)
    {
        foreach (['image', 'mobile_image'] as $field) {
            if ($banner->$field && Storage::disk('public')->exists($banner->$field)) {
                Storage::disk('public')->delete($banner->$field);
            }
        }
        $banner->delete();

        return back()->with('success', 'Banner removed.');
    }

    public function sectionUpdate(Request $request, EcomSection $section)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:160',
            'subtitle' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'limit_count' => 'nullable|integer|min:1|max:24',
        ]);

        $section->update($data + [
            'sort_order' => (int) ($data['sort_order'] ?? $section->sort_order),
            'limit_count' => (int) ($data['limit_count'] ?? $section->limit_count),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Homepage section updated.');
    }

    public function testimonialStore(Request $request)
    {
        $data = $this->validateTestimonial($request);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('ecommerce/testimonials', 'public');
        }
        EcomTestimonial::create($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Testimonial added.');
    }

    public function testimonialUpdate(Request $request, EcomTestimonial $testimonial)
    {
        $data = $this->validateTestimonial($request);
        if ($request->hasFile('image')) {
            if ($testimonial->image && Storage::disk('public')->exists($testimonial->image)) {
                Storage::disk('public')->delete($testimonial->image);
            }
            $data['image'] = $request->file('image')->store('ecommerce/testimonials', 'public');
        }
        $testimonial->update($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Testimonial updated.');
    }

    public function testimonialDestroy(EcomTestimonial $testimonial)
    {
        $testimonial->delete();

        return back()->with('success', 'Testimonial removed.');
    }

    public function galleryStore(Request $request)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:160',
            'link' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        $data['image'] = $request->file('image')->store('ecommerce/gallery', 'public');
        EcomGallery::create($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Gallery image added.');
    }

    public function galleryDestroy(EcomGallery $gallery)
    {
        if (Storage::disk('public')->exists($gallery->image)) {
            Storage::disk('public')->delete($gallery->image);
        }
        $gallery->delete();

        return back()->with('success', 'Gallery image removed.');
    }

    protected function validateBanner(Request $request): array
    {
        return $request->validate([
            'type' => 'required|in:hero,promo,editorial',
            'position' => 'nullable|string|max:30',
            'kicker' => 'nullable|string|max:120',
            'title' => 'required|string|max:160',
            'subtitle' => 'nullable|string|max:255',
            'button_text' => 'nullable|string|max:60',
            'button_link' => 'nullable|string|max:255',
            'theme' => 'nullable|string|max:30',
            'sort_order' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:6144',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);
    }

    protected function validateTestimonial(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120',
            'designation' => 'nullable|string|max:120',
            'quote' => 'required|string|max:1000',
            'rating' => 'nullable|integer|min:1|max:5',
            'sort_order' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);
    }
}
