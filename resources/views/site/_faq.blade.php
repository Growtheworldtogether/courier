@php
    $drop = $dropoffs
        ? 'Bring it to one of our drop-off locations, for example: '.implode('; ', array_slice($dropoffs, 0, 6)).'. Use Find Closest Location at the top of the page to search by ZIP code, city or state. Or choose "Pick it up from me" when you book and we call to arrange a time.'
        : 'Choose "Pick it up from me" when you book and we call to arrange a time, or use Find Closest Location at the top of the page to search for the drop-off location nearest to you.';
    $contact = 'Our headquarters is at '.($brand['brand_address'] ?: 'Atlanta, GA').($brand['brand_hours'] ? ' ('.$brand['brand_hours'].')' : '')
        .($brand['brand_phone'] ? '. Call '.$brand['brand_phone'] : '').($brand['brand_email'] ? ($brand['brand_phone'] ? ', or email ' : '. Email ').$brand['brand_email'] : '').'.';
    $faqs = [
        ['How do I ship a package?', 'Open Create a Shipment, say who it is from and who it is for, what is inside and how much it weighs, pick a service and pay. You get a tracking number straight away.'],
        ['How is my price worked out?', 'From the service you pick, where the package is going and its billable weight, which is the larger of the real weight and the weight worked out from its size. You see the price before you book, and we confirm the final price when the package reaches us.'],
        ['How do I pay?', 'Pay by bank transfer using the details and invoice reference shown when you book and on your tracking page. Once we see your payment we confirm your shipment.'],
        ['Where can I drop off my package?', $drop],
        ['What can\'t I ship?', 'Some items cannot be shipped, such as loose batteries, aerosols and anything flammable. If you are not sure about an item, ask us before you book.'],
        ['How long will delivery take?', 'Each service shows its delivery time. Times count from when we receive your package, and customs can add time on international shipments.'],
        ['What does On Hold mean?', 'We pause a shipment when we need something from you. Your tracking page shows the reason and what to do next.'],
        ['Where do I find my tracking number?', 'On your receipt and under the barcode on your label: two letters followed by 16 numbers or letters. Scanning the QR code on the label opens your tracking page directly.'],
        ['How do I contact you?', $contact],
    ];
@endphp
<div class="faq" id="faq">
    @foreach ($faqs as [$q, $a])
        <details><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
    @endforeach
</div>
