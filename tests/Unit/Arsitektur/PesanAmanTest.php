<?php

namespace Tests\Unit\Arsitektur;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class PesanAmanTest extends TestCase
{
    public function test_controller_tidak_menangkap_runtime_exception_generik(): void
    {
        $akar = dirname(__DIR__, 3).'/app';

        $berkas = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($akar));

        foreach ($berkas as $file) {
            if (! $file instanceof SplFileInfo || ! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $path = $file->getPathname();

            if (! str_contains($path, '/Controllers/')) {
                continue;
            }

            $isi = (string) file_get_contents($path);

            $this->assertStringNotContainsString(
                'catch (\RuntimeException',
                $isi,
                'Controller masih menangkap RuntimeException generik: '.$path,
            );
        }
    }
}
