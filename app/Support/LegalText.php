<?php

namespace App\Support;

/**
 * Plain-language starting text for the legal pages. It names the business from Branding settings.
 * It is a template: the owner should have it checked against their own business and local law.
 */
class LegalText
{
    public const PAGES = [
        'terms' => 'Terms and Conditions',
        'privacy' => 'Privacy Notice',
        'cookies' => 'Cookie Settings',
    ];

    /** @return array{title:string, intro:string, sections:array<int,array{0:string,1:string}>} */
    public static function get(string $page, array $b): array
    {
        $name = $b['brand_legal_name'] ?: $b['brand_name'];
        $reach = trim(($b['brand_email'] ? 'email '.$b['brand_email'] : '').($b['brand_email'] && $b['brand_phone'] ? ' or ' : '').($b['brand_phone'] ? 'call '.$b['brand_phone'] : ''));
        $reach = $reach !== '' ? 'You can '.$reach.', or write to us at '.($b['brand_address'] ?: 'our headquarters').'.' : 'You can write to us at '.($b['brand_address'] ?: 'our headquarters').'.';

        return match ($page) {
            'terms' => [
                'title' => 'Terms and Conditions',
                'intro' => 'These terms apply when you use the '.$name.' website to request, pay for or track a shipment.',
                'sections' => [
                    ['Using this website', 'You may use this website to get a price, request a shipment and follow its progress. Please give accurate details, including addresses, phone numbers and what is inside the package, because delivery and customs depend on them.'],
                    ['Shipment requests', 'A shipment you create online is a request. It becomes a confirmed shipment when we confirm it, which we do once your payment has been received. We may decline a request, for example if an item cannot be shipped or the details are incomplete.'],
                    ['Prices and payment', 'The price shown when you book comes from the service you choose, the destination and the billable weight of your package. We confirm the final price when the package reaches us. You pay by bank transfer using the details and invoice reference we give you.'],
                    ['Items we cannot ship', 'Some items cannot be shipped, such as loose batteries, aerosols and anything flammable. Please ask us before booking if you are unsure about an item. We may refuse or hold a package that contains something we cannot carry.'],
                    ['Delivery times and customs', 'Delivery times shown for a service are estimates and count from when we receive your package. International shipments pass through customs, which can add time. If a shipment is held, its tracking page shows the reason and what to do next. You are responsible for any duties, taxes or fees that apply at the destination.'],
                    ['Tracking', 'Every shipment has its own tracking number. Anyone who has the number can see the progress of that shipment, so share it only with people you trust.'],
                    ['Loss and damage', 'Tell us as soon as you can if a package is late, damaged or missing, and we will look into it. Our responsibility for loss or damage is limited as far as the law allows, so please consider insuring anything of high value.'],
                    ['Changes to these terms', 'We may update these terms from time to time. The version on this page is the one that applies when you book.'],
                    ['Contact', $reach],
                ],
            ],
            'privacy' => [
                'title' => 'Privacy Notice',
                'intro' => 'This notice explains what '.$name.' collects when you use this website and what we do with it.',
                'sections' => [
                    ['What we collect', 'When you request a shipment we collect the names, addresses, phone numbers and email address you enter for the sender and receiver, the contents and weight of the package, and the service you choose. When you pay we keep the invoice reference and the status of the payment.'],
                    ['How we use it', 'We use this information to price, collect, move and deliver your shipment, to prepare customs paperwork, to show you its progress, to contact you about it and to keep our accounts.'],
                    ['Who we share it with', 'We share only what is needed to deliver a shipment: with the people who carry and deliver it, and with customs and other authorities when the law requires it. We do not sell your personal information.'],
                    ['What other people can see', 'A tracking page shows the progress of a shipment and the city of its destination. It does not show street addresses, phone numbers or what is inside the package.'],
                    ['How long we keep it', 'We keep shipment records for as long as we need them to run our service, handle questions and meet legal and accounting duties, and then we delete or anonymise them.'],
                    ['Your choices', 'You can ask us what we hold about you, ask us to correct it, or ask us to delete it where the law lets us. '.$reach],
                    ['Cookies and storage', 'The website uses a small number of cookies and browser storage to work. See the Cookie Settings page for the details.'],
                    ['Changes to this notice', 'We may update this notice from time to time. The version on this page is the current one.'],
                ],
            ],
            default => [
                'title' => 'Cookie Settings',
                'intro' => 'This page explains the cookies and browser storage the '.$name.' website uses, and lets you clear what is saved on this device.',
                'sections' => [
                    ['Cookies that make the site work', 'We use a session cookie and a security token so that forms, such as creating a shipment, work and cannot be submitted by other sites. They are needed for the site to function and expire when your session ends.'],
                    ['Recently Tracked', 'When you open a tracking page, the tracking number is saved in your browser on this device so it can appear under Recently Tracked on the Track a Package page. It is never sent to us for this purpose and you can clear it below.'],
                    ['What we do not use', 'We do not use advertising cookies, and we do not use cookies to follow you across other websites.'],
                ],
            ],
        };
    }
}
