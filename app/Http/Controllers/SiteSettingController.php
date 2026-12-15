<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Support\CatalogCache;
use App\Support\FooterSettings;
use Illuminate\Http\Request;

class SiteSettingController extends Controller
{
    /** Public: footer content for the storefront (cached; flushed when the admin saves). */
    public function getFooter()
    {
        $footer = CatalogCache::remember('settings:footer', 3600, fn () => FooterSettings::merge(SiteSetting::getValue(FooterSettings::KEY)));

        return $this->success('Footer retrieved successfully', $footer);
    }

    /** Admin: same data plus the allowed option lists for the editor. */
    public function getAdminFooter()
    {
        return $this->success('Footer retrieved successfully', [
            'footer' => FooterSettings::merge(SiteSetting::getValue(FooterSettings::KEY)),
            'options' => [
                'social_platforms' => FooterSettings::SOCIAL_PLATFORMS,
                'payment_methods' => FooterSettings::PAYMENT_METHODS,
            ],
        ]);
    }

    public function updateFooter(Request $request)
    {
        $data = $this->validate($request, FooterSettings::rules(), FooterSettings::messages());

        SiteSetting::putValue(FooterSettings::KEY, FooterSettings::clean($data));

        return $this->success('Footer updated successfully', FooterSettings::merge(SiteSetting::getValue(FooterSettings::KEY)));
    }

    /** Admin: drop saved content and go back to the defaults. */
    public function resetFooter()
    {
        SiteSetting::where('key', FooterSettings::KEY)->get()->each->delete();

        return $this->success('Footer reset to defaults', FooterSettings::defaults());
    }
}
