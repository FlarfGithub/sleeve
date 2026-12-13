<?php

return [
    'version' => '0.2.1',
    'directory' => env('SLEEVE_DOWNLOAD_DIRECTORY', storage_path('app/downloads')),
    'packages' => [
        'android' => [
            'name' => 'Android',
            'suffix' => 'android.apk',
            'mime' => 'application/vnd.android.package-archive',
            'url' => 'https://github.com/FlarfGithub/sleeve/releases/download/installer/sleeve-studio.apk',
        ],
        'linux' => [
            'name' => 'Linux', 'suffix' => 'linux-x64.AppImage', 'mime' => 'application/vnd.appimage',
            'url' => 'https://github.com/FlarfGithub/sleeve/releases/download/installer/Sleeve.Studio-0.2.1.AppImage',
        ],
        'windows' => [
            'name' => 'Windows', 'suffix' => 'windows-x64-setup.exe', 'mime' => 'application/vnd.microsoft.portable-executable',
            'url' => 'https://github.com/FlarfGithub/sleeve/releases/download/installer/Sleeve.Studio.Setup.0.2.1.exe',
        ],
        'linux-deb' => [
            'name' => 'Linux DEB', 'suffix' => 'linux-x64.deb', 'mime' => 'application/vnd.debian.binary-package',
            'url' => 'https://github.com/FlarfGithub/sleeve/releases/download/installer/sleeve-ui_0.2.1_amd64.deb',
        ],
        'linux-rpm' => [
            'name' => 'Linux RPM', 'suffix' => 'linux-x64.rpm', 'mime' => 'application/x-rpm',
            'url' => 'https://github.com/FlarfGithub/sleeve/releases/download/installer/sleeve-ui-0.2.1.x86_64.rpm',
        ],
    ],
];
