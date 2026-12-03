<?php

namespace Tests;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * The "public" disk as its concrete adapter, so the fake's assertExists / assertMissing / url are typed.
     */
    protected function publicDisk(): FilesystemAdapter
    {
        return Storage::disk('public');
    }
}
