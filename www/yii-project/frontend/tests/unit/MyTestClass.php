<?php

namespace frontend\tests\unit;

// Предполагаем, что у вас есть класс MyClass
use app\components\MyClass;

class MyClassTest extends \PHPUnit\Framework\TestCase
{
    public function testAddition()
    {
        $object = new MyClass();
        // Проверяем, что 1 + 2 равно 3
        $this->assertEquals(3, $object->add(1, 2));
    }

    public function testSubtraction()
    {
        $object = new MyClass();
        // Проверяем, что 5 - 2 равно 3
        $this->assertEquals(3, $object->subtract(5, 2));
    }
}

