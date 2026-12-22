<?php

namespace Tests\Unit;

use App\Support\PublicImage;
use Tests\TestCase;

class PublicImageTest extends TestCase
{
    public function test_it_builds_a_smaller_cached_thumbnail(): void
    {
        $relative = 'items/public-image-test-'.uniqid().'.png';
        $source = storage_path('app/public/'.$relative);
        if (! is_dir(dirname($source))) {
            mkdir(dirname($source), 0755, true);
        }

        $image = imagecreatetruecolor(640, 480);
        imagefilledrectangle($image, 0, 0, 639, 479, imagecolorallocate($image, 16, 185, 129));
        imagepng($image, $source);
        imagedestroy($image);

        $thumb = PublicImage::ensureThumb($relative, 192);
        $this->assertNotNull($thumb);
        $this->assertFileExists(storage_path('app/public/'.$thumb));

        $info = getimagesize(storage_path('app/public/'.$thumb));
        $this->assertSame(192, $info[0]);
        $this->assertLessThan(filesize($source), filesize(storage_path('app/public/'.$thumb)));
        $this->assertStringContainsString('/storage/'.$thumb, PublicImage::url($relative, 192));

        @unlink($source);
        @unlink(storage_path('app/public/'.$thumb));
    }

    public function test_it_rejects_parent_paths(): void
    {
        $this->assertNull(PublicImage::relative('../secret.png'));
        $this->assertNull(PublicImage::url('../secret.png', 192));
    }
}
