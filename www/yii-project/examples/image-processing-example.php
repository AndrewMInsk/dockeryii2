<?php

/**
 * Пример использования компонента ImageMagick в Yii2
 * 
 * Этот файл демонстрирует основные операции с изображениями
 */

// Подключаем автозагрузчик Yii2
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

// Конфигурация приложения
$config = [
    'id' => 'image-processing-example',
    'basePath' => dirname(__DIR__),
    'components' => [
        'imageMagick' => [
            'class' => 'common\components\ImageMagick',
            'tempDir' => '@runtime/temp',
            'maxQuality' => 95,
            'maxColors' => 256,
            'defaultFormat' => 'jpeg',
        ],
    ],
];

// Создаем приложение
(new yii\web\Application($config));

use common\components\ImageMagick;

class ImageProcessingExample
{
    /**
     * @var ImageMagick
     */
    protected $imageMagick;
    
    /**
     * @var string Директория для примеров изображений
     */
    protected $examplesDir;
    
    public function __construct()
    {
        $this->imageMagick = \Yii::$app->imageMagick;
        $this->examplesDir = __DIR__ . '/images';
        
        // Создаем директорию для примеров
        if (!is_dir($this->examplesDir)) {
            mkdir($this->examplesDir, 0775, true);
        }
    }
    
    /**
     * Создание тестового изображения для примеров
     */
    public function createTestImage()
    {
        $path = $this->examplesDir . '/original.jpg';
        
        $imagick = new \Imagick();
        $imagick->newImage(1200, 800, new \ImagickPixel('lightblue'));
        
        // Добавляем градиент
        $draw = new \ImagickDraw();
        $draw->setFillColor(new \ImagickPixel('white'));
        $draw->setFontSize(64);
        $draw->annotation(100, 400, 'Yii2 ImageMagick Example');
        
        $imagick->drawImage($draw);
        $imagick->writeImage($path);
        $imagick->clear();
        
        echo "✅ Создано тестовое изображение: {$path}\n";
        return $path;
    }
    
    /**
     * Пример 1: Изменение размера изображения
     */
    public function resizeExample()
    {
        echo "\n📸 Пример 1: Изменение размера изображения\n";
        
        $source = $this->createTestImage();
        $destination = $this->examplesDir . '/resized.jpg';
        
        try {
            // Изменение размера с сохранением пропорций
            $result = $this->imageMagick->resize($source, 800, 600, $destination, true);
            
            echo "✅ Изображение успешно изменено: {$result}\n";
            
            // Получаем информацию об изображении
            $info = $this->imageMagick->getInfo($result);
            echo "📏 Размеры: {$info['width']}x{$info['height']} px\n";
            echo "📊 Формат: {$info['format']}\n";
            echo "🗂️ Размер файла: " . round($info['filesize'] / 1024, 2) . " KB\n";
            
        } catch (\Exception $e) {
            echo "❌ Ошибка: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Пример 2: Обрезка изображения
     */
    public function cropExample()
    {
        echo "\n✂️ Пример 2: Обрезка изображения\n";
        
        $source = $this->createTestImage();
        $destination = $this->examplesDir . '/cropped.jpg';
        
        try {
            // Обрезка по центру
            $result = $this->imageMagick->crop($source, 600, 400, null, null, $destination);
            
            echo "✅ Изображение успешно обрезано: {$result}\n";
            
            $info = $this->imageMagick->getInfo($result);
            echo "📏 Размеры: {$info['width']}x{$info['height']} px\n";
            
        } catch (\Exception $e) {
            echo "❌ Ошибка: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Пример 3: Наложение водяного знака
     */
    public function watermarkExample()
    {
        echo "\n💧 Пример 3: Наложение водяного знака\n";
        
        $source = $this->createTestImage();
        $watermark = $this->createWatermark();
        $destination = $this->examplesDir . '/with_watermark.jpg';
        
        try {
            $result = $this->imageMagick->watermark(
                $source, 
                $watermark, 
                'bottom-right', 
                20, 
                0.6, 
                $destination
            );
            
            echo "✅ Водяной знак наложен: {$result}\n";
            
        } catch (\Exception $e) {
            echo "❌ Ошибка: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Создание водяного знака для примера
     */
    protected function createWatermark()
    {
        $path = $this->examplesDir . '/watermark.png';
        
        $imagick = new \Imagick();
        $imagick->newImage(300, 100, new \ImagickPixel('transparent'));
        
        $draw = new \ImagickDraw();
        $draw->setFillColor(new \ImagickPixel('rgba(255, 255, 255, 0.7)'));
        $draw->setFontSize(32);
        $draw->setFontWeight(700);
        $draw->annotation(20, 70, '© Yii2 ImageMagick');
        
        $imagick->drawImage($draw);
        $imagick->writeImage($path);
        $imagick->clear();
        
        return $path;
    }
    
    /**
     * Пример 4: Оптимизация изображения
     */
    public function optimizeExample()
    {
        echo "\n⚡ Пример 4: Оптимизация изображения\n";
        
        $source = $this->createTestImage();
        $destination = $this->examplesDir . '/optimized.jpg';
        
        try {
            $result = $this->imageMagick->optimize($source, $destination, 85, 200);
            
            echo "✅ Изображение оптимизировано: {$result}\n";
            
            $originalInfo = $this->imageMagick->getInfo($source);
            $optimizedInfo = $this->imageMagick->getInfo($result);
            
            $originalSize = $originalInfo['filesize'];
            $optimizedSize = $optimizedInfo['filesize'];
            $saved = round((($originalSize - $optimizedSize) / $originalSize) * 100, 2);
            
            echo "📊 Оригинал: " . round($originalSize / 1024, 2) . " KB\n";
            echo "📊 Оптимизировано: " . round($optimizedSize / 1024, 2) . " KB\n";
            echo "💾 Экономия: {$saved}%\n";
            
        } catch (\Exception $e) {
            echo "❌ Ошибка: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Пример 5: Конвертация формата
     */
    public function convertExample()
    {
        echo "\n🔄 Пример 5: Конвертация формата\n";
        
        $source = $this->createTestImage();
        $destination = $this->examplesDir . '/converted.png';
        
        try {
            $result = $this->imageMagick->convert($source, 'png', $destination);
            
            echo "✅ Формат изменен: {$result}\n";
            
            $info = $this->imageMagick->getInfo($result);
            echo "📊 Формат: {$info['format']}\n";
            echo "📏 Размеры: {$info['width']}x{$info['height']} px\n";
            
        } catch (\Exception $e) {
            echo "❌ Ошибка: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Пример 6: Поворот изображения
     */
    public function rotateExample()
    {
        echo "\n🔄 Пример 6: Поворот изображения\n";
        
        $source = $this->createTestImage();
        $destination = $this->examplesDir . '/rotated.jpg';
        
        try {
            $result = $this->imageMagick->rotate($source, 45, 'transparent', $destination);
            
            echo "✅ Изображение повернуто: {$result}\n";
            
            $info = $this->imageMagick->getInfo($result);
            echo "📏 Размеры: {$info['width']}x{$info['height']} px\n";
            
        } catch (\Exception $e) {
            echo "❌ Ошибка: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Пример 7: Комплексная обработка
     */
    public function complexProcessingExample()
    {
        echo "\n🎯 Пример 7: Комплексная обработка\n";
        
        $source = $this->createTestImage();
        $watermark = $this->createWatermark();
        
        try {
            // 1. Создаем превью
            $preview = $this->imageMagick->resize($source, 400, 300);
            echo "✅ Превью создано: {$preview}\n";
            
            // 2. Создаем большую версию с водяным знаком
            $large = $this->imageMagick->resize($source, 1000, 750);
            $largeWithWatermark = $this->imageMagick->watermark($large, $watermark, 'bottom-right', 30, 0.5);
            echo "✅ Большая версия с водяным знаком: {$largeWithWatermark}\n";
            
            // 3. Создаем миниатюру
            $thumbnail = $this->imageMagick->crop($source, 150, 150);
            $thumbnailOptimized = $this->imageMagick->optimize($thumbnail, null, 75, 128);
            echo "✅ Миниатюра оптимизирована: {$thumbnailOptimized}\n";
            
            // 4. Конвертируем в WebP для современных браузеров
            $webp = $this->imageMagick->convert($source, 'webp');
            echo "✅ WebP версия: {$webp}\n";
            
            echo "🎉 Комплексная обработка завершена!\n";
            
        } catch (\Exception $e) {
            echo "❌ Ошибка: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Пример использования в контроллере
     */
    public function controllerExample()
    {
        echo "\n💻 Пример использования в контроллере:\n";
        
        $code = <<< 'PHP'
// В контроллере Yii2
public function actionUpload()
{
    \$model = new ImageUploadForm();
    
    if (\$model->load(\Yii::\$app->request->post())) {
        \$file = \$model->imageFile;
        
        if (\$file) {
            \$uploadPath = '@webroot/uploads/images/';
            \$fileName = uniqid() . '.' . \$file->extension;
            \$fullPath = \Yii::getAlias(\$uploadPath . \$fileName);
            
            // Сохраняем оригинальное изображение
            \$file->saveAs(\$fullPath);
            
            // Создаем различные версии изображения
            \$imageMagick = \Yii::\$app->imageMagick;
            
            // Превью
            \$previewPath = \Yii::getAlias(\$uploadPath . 'preview_' . \$fileName);
            \$imageMagick->resize(\$fullPath, 300, 200, \$previewPath);
            
            // Миниатюра
            \$thumbPath = \Yii::getAlias(\$uploadPath . 'thumb_' . \$fileName);
            \$imageMagick->crop(\$fullPath, 100, 100, null, null, \$thumbPath);
            \$imageMagick->optimize(\$thumbPath, null, 80, 128);
            
            // С водяным знаком
            \$watermarkPath = \Yii::getAlias(\$uploadPath . 'watermarked_' . \$fileName);
            \$imageMagick->watermark(\$fullPath, '@webroot/watermark.png', 'bottom-right', 20, 0.6, \$watermarkPath);
            
            return \$this->redirect(['view', 'id' => \$model->id]);
        }
    }
    
    return \$this->render('upload', ['model' => \$model]);
}
PHP;
        
        echo $code;
    }
    
    /**
     * Запуск всех примеров
     */
    public function runAllExamples()
    {
        echo "🚀 Запуск примеров использования ImageMagick в Yii2\n";
        echo "================================================\n";
        
        $this->resizeExample();
        $this->cropExample();
        $this->watermarkExample();
        $this->optimizeExample();
        $this->convertExample();
        $this->rotateExample();
        $this->complexProcessingExample();
        $this->controllerExample();
        
        echo "\n✅ Все примеры выполнены!\n";
        echo "📁 Изображения сохранены в директории: {$this->examplesDir}\n";
    }
}

// Запуск примеров
$example = new ImageProcessingExample();
$example->runAllExamples();