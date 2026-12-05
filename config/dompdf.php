<?php

// Only what differs from the package's own settings. dompdf looks for the public folder at base_path('public'),
// which does not exist when the host gives you public_html beside the app folder, so it is told where it is.
return [
    'public_path' => public_path(),
];
