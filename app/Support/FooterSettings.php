<?php

namespace App\Support;

/**
 * Shape, defaults and validation rules of the footer content managed from the admin panel.
 */
class FooterSettings
{
    public const KEY = 'footer';

    public const SOCIAL_PLATFORMS = ['facebook', 'instagram', 'youtube', 'tiktok', 'twitter', 'whatsapp', 'linkedin', 'pinterest', 'messenger'];

    public const PAYMENT_METHODS = ['cod', 'bkash', 'nagad', 'rocket', 'visa', 'mastercard', 'amex'];

    /** Links may be site paths (/shop), full URLs, or mailto:/tel: links. */
    private const LINK = 'regex:/^(\/|https?:\/\/|mailto:|tel:)\S*$/i';

    public static function defaults(): array
    {
        return [
            'about' => 'Kidspare brings you quality clothes, toys and essentials for kids — carefully picked, fairly priced and delivered to your door.',
            'contact' => [
                'phone' => '',
                'email' => '',
                'address' => '',
                'hours' => 'Sat – Thu, 10:00 AM – 8:00 PM',
            ],
            'social' => [],
            'columns' => [
                [
                    'title' => 'Shop',
                    'links' => [
                        ['label' => 'All products', 'url' => '/products'],
                        ['label' => 'On sale', 'url' => '/products?on_sale=1'],
                        ['label' => 'Blog', 'url' => '/blogs'],
                    ],
                ],
                [
                    'title' => 'My account',
                    'links' => [
                        ['label' => 'Sign in', 'url' => '/signIn'],
                        ['label' => 'My orders', 'url' => '/orders'],
                        ['label' => 'Wishlist', 'url' => '/wishlist'],
                        ['label' => 'Cart', 'url' => '/cart'],
                    ],
                ],
                [
                    'title' => 'Help',
                    'links' => [
                        ['label' => 'Privacy policy', 'url' => '/privacyPolicy'],
                        ['label' => 'Terms of service', 'url' => '/termsOfService'],
                    ],
                ],
            ],
            'payment_methods' => ['cod', 'bkash', 'nagad'],
            'copyright' => '© {year} Kidspare. All rights reserved.',
        ];
    }

    /** Saved settings merged over the defaults, so newly added fields always exist. */
    public static function merge(array $saved): array
    {
        $defaults = self::defaults();
        $merged = array_merge($defaults, array_intersect_key($saved, $defaults));
        $merged['contact'] = array_merge($defaults['contact'], array_intersect_key($saved['contact'] ?? [], $defaults['contact']));

        return $merged;
    }

    public static function rules(): array
    {
        return [
            'about' => 'nullable|string|max:600',
            'contact' => 'nullable|array',
            'contact.phone' => 'nullable|string|max:40',
            'contact.email' => 'nullable|email|max:120',
            'contact.address' => 'nullable|string|max:300',
            'contact.hours' => 'nullable|string|max:120',
            'social' => 'nullable|array|max:10',
            'social.*.platform' => 'required|in:'.implode(',', self::SOCIAL_PLATFORMS),
            'social.*.url' => 'required|url|max:300',
            'columns' => 'nullable|array|max:4',
            'columns.*.title' => 'required|string|max:60',
            'columns.*.links' => 'nullable|array|max:10',
            'columns.*.links.*.label' => 'required|string|max:60',
            'columns.*.links.*.url' => ['required', 'string', 'max:300', self::LINK],
            'payment_methods' => 'nullable|array',
            'payment_methods.*' => 'in:'.implode(',', self::PAYMENT_METHODS),
            'copyright' => 'nullable|string|max:200',
        ];
    }

    public static function messages(): array
    {
        return [
            'social.*.url.url' => 'Each social link must be a full URL starting with https://',
            'columns.*.links.*.url.regex' => 'Footer links must start with / (a page on this site), https://, mailto: or tel:',
            'columns.max' => 'The footer can have at most 4 link columns.',
        ];
    }

    /** Keep only known fields, with empty strings instead of nulls and re-indexed lists. */
    public static function clean(array $input): array
    {
        $str = fn ($v) => trim((string) ($v ?? ''));

        return [
            'about' => $str($input['about'] ?? ''),
            'contact' => [
                'phone' => $str($input['contact']['phone'] ?? ''),
                'email' => $str($input['contact']['email'] ?? ''),
                'address' => $str($input['contact']['address'] ?? ''),
                'hours' => $str($input['contact']['hours'] ?? ''),
            ],
            'social' => array_values(array_map(fn ($s) => [
                'platform' => $s['platform'],
                'url' => $str($s['url']),
            ], $input['social'] ?? [])),
            'columns' => array_values(array_map(fn ($c) => [
                'title' => $str($c['title']),
                'links' => array_values(array_map(fn ($l) => [
                    'label' => $str($l['label']),
                    'url' => $str($l['url']),
                ], $c['links'] ?? [])),
            ], $input['columns'] ?? [])),
            'payment_methods' => array_values(array_unique($input['payment_methods'] ?? [])),
            'copyright' => $str($input['copyright'] ?? ''),
        ];
    }
}
