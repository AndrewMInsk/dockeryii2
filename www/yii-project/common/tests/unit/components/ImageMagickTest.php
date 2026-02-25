<?php

namespace common\tests\unit\components;

use common\components\ImageMagick;
use yii\di\Container;
use yii\di\NotInstantiableException;
use yii\test\FileHelper;
use yii\test\TestCase;

/**
 * Тесты для компонента ImageMagick
 */
class ImageMagickTest extends TestCase
{
    /**
     * @var ImageMagick
     */
    protected $imageMagick;
    
    /**
     * @var string Временная директория для тестов
     */
    protected $tempDir;
    
    /**
     * @var string Путь к тестовому изображению
     */
    protected $testImage;
    
    /**
     * @var string Путь к тестовому водяному знаку
     */
    protected $testWatermark;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        // Проверяем наличие расширения imagick
        if (!extension_loaded('imagick')) {
            $this->markTestSkipped('Расширение imagick не установлено');
        }
        
        // Создаем временную директорию
        $this->tempDir = \Yii::getAlias('@runtime/test_images');
        FileHelper::createDirectory($this->tempDir, 0775, true);
        
        // Создаем тестовое изображение
        $this->testImage = $this->createTestImage();
        
        // Создаем тестовый водяной знак
        $this->testWatermark = $this->createTestWatermark();
        
        // Создаем экземпляр компонента
        $this->imageMagick = new ImageMagick([
            'tempDir' => $this->tempDir,
        ]);
    }
    
    protected function tearDown(): void
    {
        // Очищаем временные файлы
        FileHelper::removeDirectory($this->tempDir);
        
        parent::tearDown();
    }
    
    /**
     * Создание тестового изображения
     */
    protected function createTestImage()
    {
        $path = $this->tempDir . '/test_image.jpg';
        
        $imagick = new \Imagick();
        $imagick->newImage(800, 600, new \ImagickPixel('white'));
        
        // Добавляем текст для наглядности
        $draw = new \ImagickDraw();
        $draw->setFillColor(new \ImagickPixel('black'));
        $draw->setFontSize(48);
        $draw->annotation(100, 300, 'Test Image 800x600');
        
        $imagick->drawImage($draw);
        $imagick->writeImage($path);
        $imagick->clear();
        
        return $path;
    }
    
    /**
     * Создание тестового водяного знака
     */
    protected function createTestWatermark()
    {
        $path = $this->tempDir . '/test_watermark.png';
        
        $imagick = new \Imagick();
        $imagick->newImage(200, 100, new \ImagickPixel('transparent'));
        
        // Добавляем текст для водяного знака
        $draw = new \ImagickDraw();
        $draw->setFillColor(new \ImagickPixel('rgba(255, 255, 255, 0.5)'));
        $draw->setFontSize(24);
        $draw->annotation(10, 60, 'WATERMARK');
        
        $imagick->drawImage($draw);
        $imagick->writeImage($path);
        $imagick->clear();
        
        return $path;
    }
    
    /**
     * Тест: изменение размера изображения
     */
    public function testResize()
    {
        $result = $this->imageMagick->resize($this->testImage, 400, 300);
        
        $this->assertFileExists($result);
        
        $imagick = new \Imagick($result);
        $this->assertEquals(400, $imagick->getImageWidth());
        $this->assertEquals(300, $imagick->getImageHeight());
        $imagick->clear();
    }
    
    /**
     * Тест: изменение размера с сохранением пропорций
     */
    public function testResizeKeepAspectRatio()
    {
        $result = $this->imageMagick->resize($this->testImage, 200, 200, null, true);
        
        $this->assertFileExists($result);
        
        $imagick = new \Imagick($result);
        // При сохранении пропорций одна из сторон будет 200px, другая меньше
        $width = $imagick->getImageWidth();
        $height = $imagick->getImageHeight();
        
        $this->assertTrue($width <= 200 && $height <= 200);
        $this->assertTrue($width == 200 || $height == 200);
        $imagick->clear();
    }
    
    /**
     * Тест: обрезка изображения
     */
    public function testCrop()
    {
        $result = $this->imageMagick->crop($this->testImage, 300, 200, 100, 100);
        
        $this->assertFileExists($result);
        
        $imagick = new \Imagick($result);
        $this->assertEquals(300, $imagick->getImageWidth());
        $this->assertEquals(200, $imagick->getImageHeight());
        $imagick->clear();
    }
    
    /**
     * Тест: обрезка по центру
     */
    public function testCropCenter()
    {
        $result = $this->imageMagick->crop($this->testImage, 400, 300);
        
        $this->assertFileExists($result);
        
        $imagick = new \Imagick($result);
        $this->assertEquals(400, $imagick->getImageWidth());
        $this->assertEquals(300, $imagick->getImageHeight());
        $imagick->clear();
    }
    
    /**
     * Тест: наложение водяного знака
     */
    public function testWatermark()
    {
        $result = $this->imageMagick->watermark($this->testImage, $this->testWatermark, 'bottom-right', 10, 0.7);
        
        $this->assertFileExists($result);
        
        // Проверяем, что файл не пустой
        $this->assertGreaterThan(0, filesize($result));
        
        // Проверяем, что изображение можно загрузить
        $imagick = new \Imagick($result);
        $this->assertEquals(800, $imagick->getImageWidth());
        $this->assertEquals(600, $imagick->getImageHeight());
        $imagick->clear();
    }
    
    /**
     * Тест: оптимизация изображения
     */
    public function testOptimize()
    {
        $result = $this->imageMagick->optimize($this->testImage, null, 80, 128);
        
        $this->assertFileExists($result);
        
        $imagick = new \Imagick($result);
        $this->assertEquals(800, $imagick->getImageWidth());
        $this->assertEquals(600, $imagick->getImageHeight());
        
        // Проверяем качество
        $this->assertEquals(80, $imagick->getImageCompressionQuality());
        $imagick->clear();
    }
    
    /**
     * Тест: конвертация формата
     */
    public function testConvert()
    {
        $result = $this->imageMagick->convert($this->testImage, 'png');
        
        $this->assertFileExists($result);
        $this->assertStringEndsWith('.png', $result);
        
        $imagick = new \Imagick($result);
        $this->assertEquals('PNG', $imagick->getImageFormat());
        $imagick->clear();
    }
    
    /**
     * Тест: поворот изображения
     */
    public function testRotate()
    {
        $result = $this->imageMagick->rotate($this->testImage, 90);
        
        $this->assertFileExists($result);
        
        $imagick = new \Imagick($result);
        // После поворота на 90 градусов ширина и высота меняются местами
        $this->assertEquals(600, $imagick->getImageWidth());
        $this->assertEquals(800, $imagick->getImageHeight());
        $imagick->clear();
    }
    
    /**
     * Тест: получение информации об изображении
     */
    public function testGetInfo()
    {
        $info = $this->imageMagick->getInfo($this->testImage);
        
        $this->assertIsArray($info);
        $this->assertArrayHasKey('width', $info);
        $this->assertArrayHasKey('height', $info);
        $this->assertArrayHasKey('format', $info);
        $this->assertArrayHasKey('filesize', $info);
        
        $this->assertEquals(800, $info['width']);
        $this->assertEquals(600, $info['height']);
        $this->assertEquals('JPEG', $info['format']);
        $this->assertGreaterThan(0, $info['filesize']);
    }
    
    /**
     * Тест: обработка несуществующего изображения
     */
    public function testNonExistentImage()
    {
        $this->expectException(\Exception::class);
        $this->imageMagick->resize('/non/existent/image.jpg', 100, 100);
    }
    
    /**
     * Тест: обработка несуществующего водяного знака
     */
    public function testNonExistentWatermark()
    {
        $this->expectException(\Exception::class);
        $this->imageMagick->watermark($this->testImage, '/non/existent/watermark.png');
    }
    
    /**
     * Тест: очистка временных файлов
     */
    public function testCleanupTempFiles()
    {
        // Создаем старый временный файл
        $oldFile = $this->tempDir . '/old_file.jpg';
        file_put_contents($oldFile, 'test content');
        
        // Устанавливаем время создания файла в прошлое (1 час назад)
        $oldTime = time() - 3600;
        touch($oldFile, $oldTime);
        
        // Создаем новый файл
        $newFile = $this->tempDir . '/new_file.jpg';
        file_put_contents($newFile, 'test content');
        
        // Очищаем файлы старше 30 минут
        $count = $this->imageMagick->cleanupTempFiles(30);
        
        $this->assertEquals(1, $count);
        $this->assertFileDoesNotExist($oldFile);
        $this->assertFileExists($newFile);
    }
    
    /**
     * Тест: проверка инициализации без расширения imagick
     */
    public function testInitWithoutImagickExtension()
    {
        // Создаем мок без расширения imagick
        $this->mockWebApplication([
            'components' => [
                'imageMagick' => [
                    'class' => ImageMagick::class,
                ],
            ],
        ]);
        
        // Мокаем extension_loaded для возврата false
        $this->mock('extension_loaded', function($extension) {
            return $extension !== 'imagick';
        });
        
        $this->expectException(NotInstantiableException::class);
        
        \Yii::$app->imageMagick;
    }
}