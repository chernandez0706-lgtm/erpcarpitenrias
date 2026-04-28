<?php
file_put_contents("tailwindcss.exe", fopen("https://github.com/tailwindlabs/tailwindcss/releases/latest/download/tailwindcss-windows-x64.exe", 'r'));
echo "Tailwind Standalone CLI downloaded\n";
