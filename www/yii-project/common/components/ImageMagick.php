<?php

namespace common\components;

use yii\base\Component;
use yii\base\InvalidConfigException;

/**
 * Компонент для работы с изображениями через ImageMagick
 * 
 * @property-read \Imagick $imagick
 */
class ImageMagick extends Component
{
    /**
     * @var string Путь к директории для временных файлов
     */
    public $tempDir = '@runtime/temp';
    
    /**
     * @var int Максимальное качество изображения (0-100)
     */
    public $maxQuality = 95;
    
    /**
     * @var int Максимальное количество цветов для оптимизации
     */
    public $maxColors = 256;
    
    /**
     * @var string Формат по умолчанию для сохранения изображений
     */
    public $defaultFormat = 'jpeg';
    
    /**
     * @var \Imagick Экземпляр ImageMagick
     */
    private $_imagick;
    
    /**
     * Инициализация компонента
     */
    public function init()
    {
        parent::init();
        
        if (!extension_loaded('imagick')) {
            throw new InvalidConfigException('Расширение imagick не установлено');
        }
        
        $this->tempDir = \Yii::getAlias($this->tempDir);
        
        // Создаем директорию для временных файлов если ее нет
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0775, true);
        }
    }
    
    /**
     * Получение экземпляра Imagick
     * 
     * @return \Imagick
     */
    public function getImagick()
    {
        if ($this->_imagick === null) {
            $this->_imagick = new \Imagick();
        }
        return $this->_imagick;
    }
    
    /**
     * Изменение размера изображения
     * 
     * @param string $source Путь к исходному изображению
     * @param int $width Ширина
     * @param int $height Высота
     * @param string $destination Путь для сохранения результата (если не указан, создастся временный файл)
     * @param bool $keepAspectRatio Сохранять пропорции (по умолчанию true)
     * @return string Путь к обработанному изображению
     * @throws \Exception
     */
    public function resize($source, $width, $height, $destination = null, $keepAspectRatio = true)
    {
        if (!file_exists($source)) {
            throw new \Exception("Исходное изображение не найдено: {$source}");
        }
        
        $imagick = clone $this->getImagick();
        $imagick->readImage($source);
        
        if ($keepAspectRatio) {
            $imagick->thumbnailImage($width, $height, true);
        } else {
            $imagick->resizeImage($width, $height, \Imagick::FILTER_LANCZOS, 1);
        }
        
        if ($destination === null) {
            $destination = $this->getTempFileName($source);
        }
        
        $this->saveImage($imagick, $destination);
        $imagick->clear();
        
        return $destination;
    }
    
    /**
     * Обрезка изображения
     * 
     * @param string $source Путь к исходному изображению
     * @param int $width Ширина обрезки
     * @param int $height Высота обрезки
     * @param int $x Координата X начала обрезки (если не указано, обрезка по центру)
     * @param int $y Координата Y начала обрезки (если не указано, обрезка по центру)
     * @param string $destination Путь для сохранения результата
     * @return string Путь к обработанному изображению
     * @throws \Exception
     */
    public function crop($source, $width, $height, $x = null, $y = null, $destination = null)
    {
        if (!file_exists($source)) {
            throw new \Exception("Исходное изображение не найдено: {$source}");
        }
        
        $imagick = clone $this->getImagick();
        $imagick->readImage($source);
        
        $imageWidth = $imagick->getImageWidth();
        $imageHeight = $imagick->getImageHeight();
        
        // Если координаты не указаны, обрезаем по центру
        if ($x === null || $y === null) {
            $x = max(0, ($imageWidth - $width) / 2);
            $y = max(0, ($imageHeight - $height) / 2);
        }
        
        // Проверяем границы обрезки
        $x = max(0, min($x, $imageWidth - 1));
        $y = max(0, min($y, $imageHeight - 1));
        $width = min($width, $imageWidth - $x);
        $height = min($height, $imageHeight - $y);
        
        $imagick->cropImage($width, $height, $x, $y);
        
        if ($destination === null) {
            $destination = $this->getTempFileName($source);
        }
        
        $this->saveImage($imagick, $destination);
        $imagick->clear();
        
        return $destination;
    }
    
    /**
     * Наложение водяного знака
     * 
     * @param string $source Путь к исходному изображению
     * @param string $watermark Путь к водяному знаку
     * @param string $position Позиция водяного знака (top-left, top-right, bottom-left, bottom-right, center)
     * @param int $margin Отступ от края в пикселях
     * @param float $opacity Прозрачность водяного знака (0.0 - 1.0)
     * @param string $destination Путь для сохранения результата
     * @return string Путь к обработанному изображению
     * @throws \Exception
     */
    public function watermark($source, $watermark, $position = 'bottom-right', $margin = 10, $opacity = 0.5, $destination = null)
    {
        if (!file_exists($source)) {
            throw new \Exception("Исходное изображение не найдено: {$source}");
        }
        
        if (!file_exists($watermark)) {
            throw new \Exception("Водяной знак не найден: {$watermark}");
        }
        
        $imagick = clone $this->getImagick();
        $imagick->readImage($source);
        
        $watermarkImage = new \Imagick();
        $watermarkImage->readImage($watermark);
        $watermarkImage->evaluateImage(\Imagick::EVALUATE_MULTIPLY, $opacity);
        
        $imageWidth = $imagick->getImageWidth();
        $imageHeight = $imagick->getImageHeight();
        $watermarkWidth = $watermarkImage->getImageWidth();
        $watermarkHeight = $watermarkImage->getImageHeight();
        
        // Определяем позицию водяного знака
        switch ($position) {
            case 'top-left':
                $x = $margin;
                $y = $margin;
                break;
            case 'top-right':
                $x = $imageWidth - $watermarkWidth - $margin;
                $y = $margin;
                break;
            case 'bottom-left':
                $x = $margin;
                $y = $imageHeight - $watermarkHeight - $margin;
                break;
            case 'bottom-right':
                $x = $imageWidth - $watermarkWidth - $margin;
                $y = $imageHeight - $watermarkHeight - $margin;
                break;
            case 'center':
            default:
                $x = ($imageWidth - $watermarkWidth) / 2;
                $y = ($imageHeight - $watermarkHeight) / 2;
                break;
        }
        
        // Корректируем позицию, чтобы водяной знак не вылезал за границы
        $x = max(0, min($x, $imageWidth - $watermarkWidth));
        $y = max(0, min($y, $imageHeight - $watermarkHeight));
        
        $imagick->compositeImage($watermarkImage, \Imagick::COMPOSITE_OVER, $x, $y);
        
        if ($destination === null) {
            $destination = $this->getTempFileName($source);
        }
        
        $this->saveImage($imagick, $destination);
        $imagick->clear();
        $watermarkImage->clear();
        
        return $destination;
    }
    
    /**
     * Оптимизация изображения
     * 
     * @param string $source Путь к исходному изображению
     * @param string $destination Путь для сохранения результата
     * @param int $quality Качество изображения (0-100)
     * @param int $maxColors Максимальное количество цветов
     * @return string Путь к оптимизированному изображению
     * @throws \Exception
     */
    public function optimize($source, $destination = null, $quality = null, $maxColors = null)
    {
        if (!file_exists($source)) {
            throw new \Exception("Исходное изображение не найдено: {$source}");
        }
        
        $imagick = clone $this->getImagick();
        $imagick->readImage($source);
        
        // Устанавливаем качество
        $quality = $quality ?: $this->maxQuality;
        $imagick->setImageCompressionQuality($quality);
        
        // Оптимизация цветов
        $maxColors = $maxColors ?: $this->maxColors;
        if ($imagick->getImageColors() > $maxColors) {
            $imagick->quantizeImage($maxColors, \Imagick::COLORSPACE_RGB, 0, false, false);
        }
        
        // Сжатие
        $imagick->stripImage();
        
        if ($destination === null) {
            $destination = $this->getTempFileName($source);
        }
        
        $this->saveImage($imagick, $destination);
        $imagick->clear();
        
        return $destination;
    }
    
    /**
     * Конвертация формата изображения
     * 
     * @param string $source Путь к исходному изображению
     * @param string $format Целевой формат (jpeg, png, webp и т.д.)
     * @param string $destination Путь для сохранения результата
     * @return string Путь к конвертированному изображению
     * @throws \Exception
     */
    public function convert($source, $format, $destination = null)
    {
        if (!file_exists($source)) {
            throw new \Exception("Исходное изображение не найдено: {$source}");
        }
        
        $imagick = clone $this->getImagick();
        $imagick->readImage($source);
        $imagick->setImageFormat($format);
        
        if ($destination === null) {
            $info = pathinfo($source);
            $destination = $info['dirname'] . '/' . $info['filename'] . '.' . $format;
        }
        
        $this->saveImage($imagick, $destination);
        $imagick->clear();
        
        return $destination;
    }
    
    /**
     * Поворот изображения
     * 
     * @param string $source Путь к исходному изображению
     * @param float $degrees Угол поворота в градусах
     * @param string $background Цвет фона для пустых областей (по умолчанию прозрачный)
     * @param string $destination Путь для сохранения результата
     * @return string Путь к повернутому изображению
     * @throws \Exception
     */
    public function rotate($source, $degrees, $background = 'transparent', $destination = null)
    {
        if (!file_exists($source)) {
            throw new \Exception("Исходное изображение не найдено: {$source}");
        }
        
        $imagick = clone $this->getImagick();
        $imagick->readImage($source);
        
        $imagick->rotateImage(new \ImagickPixel($background), $degrees);
        
        if ($destination === null) {
            $destination = $this->getTempFileName($source);
        }
        
        $this->saveImage($imagick, $destination);
        $imagick->clear();
        
        return $destination;
    }
    
    /**
     * Получение информации об изображении
     * 
     * @param string $source Путь к изображению
     * @return array Информация об изображении
     * @throws \Exception
     */
    public function getInfo($source)
    {
        if (!file_exists($source)) {
            throw new \Exception("Изображение не найдено: {$source}");
        }
        
        $imagick = clone $this->getImagick();
        $imagick->readImage($source);
        
        $info = [
            'width' => $imagick->getImageWidth(),
            'height' => $imagick->getImageHeight(),
            'format' => $imagick->getImageFormat(),
            'colorspace' => $imagick->getImageColorspace(),
            'compression' => $imagick->getImageCompression(),
            'compression_quality' => $imagick->getImageCompressionQuality(),
            'filesize' => filesize($source),
            'mime_type' => $imagick->getImageMimeType(),
            'colors' => $imagick->getImageColors(),
            'density' => $imagick->getImageResolution(),
            'profile_names' => $imagick->getImageProfileNames(),
        ];
        
        $imagick->clear();
        
        return $info;
    }
    
    /**
     * Сохранение изображения
     * 
     * @param \Imagick $imagick Экземпляр Imagick
     * @param string $destination Путь для сохранения
     * @throws \Exception
     */
    private function saveImage(\Imagick $imagick, $destination)
    {
        // Создаем директорию если нужно
        $dir = dirname($destination);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        
        if (!$imagick->writeImage($destination)) {
            throw new \Exception("Не удалось сохранить изображение: {$destination}");
        }
    }
    
    /**
     * Генерация имени временного файла
     * 
     * @param string $source Исходный файл
     * @return string Путь к временному файлу
     */
    private function getTempFileName($source)
    {
        $info = pathinfo($source);
        $tempName = uniqid('image_', true) . '.' . $info['extension'];
        return $this->tempDir . '/' . $tempName;
    }
    
    /**
     * Очистка временных файлов старше указанного количества минут
     * 
     * @param int $minutes Возраст файлов в минутах
     * @return int Количество удаленных файлов
     */
    public function cleanupTempFiles($minutes = 60)
    {
        $count = 0;
        $cutoffTime = time() - ($minutes * 60);
        
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . '/*');
            
            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < $cutoffTime) {
                    unlink($file);
                    $count++;
                }
            }
        }
        
        return $count;
    }
}