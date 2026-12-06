<?php

declare(strict_types=1);

namespace MageOS\Faq\Test\Unit;

use MageOS\Faq\Api\Data\FaqInterface;
use PHPUnit\Framework\TestCase;

/**
 * Every interface under Api/ has a preference in etc/di.xml, to a class that implements it.
 *
 * Without one the object manager cannot build the interface: a constructor asking for it, or a
 * generated factory creating it (FaqInterfaceFactory), fails with "Cannot instantiate interface".
 * Nothing in this module builds FaqInterface that way, so its missing preference went unnoticed
 * here; another module doing so would have failed.
 *
 * A unit test has no object manager, so this reads the file. Test/Integration/DiWiringTest builds
 * the interfaces through the merged DI configuration.
 */
class DiPreferenceTest extends TestCase
{
    /**
     * Guards against a new interface landing in Api/ without a preference.
     *
     * @return void
     */
    public function testEveryInterfaceUnderApiHasAPreference(): void
    {
        $interfaces = $this->apiInterfaces();
        $missing    = array_values(array_diff($interfaces, array_keys($this->preferences())));

        // A scan that found nothing would pass for the wrong reason.
        $this->assertContains(FaqInterface::class, $interfaces);
        $this->assertSame([], $missing, 'Every interface under Api/ needs a <preference> in etc/di.xml.');
    }

    /**
     * A preference naming a class that does not exist, or one that does not implement the
     * interface, fails only when something asks for the interface.
     *
     * @return void
     */
    public function testEachPreferenceIsAClassThatImplementsItsInterface(): void
    {
        $preferences = $this->preferences();
        $wrong       = [];
        foreach ($preferences as $interface => $type) {
            if (!class_exists($type) || !is_a($type, $interface, true)) {
                $wrong[] = $interface . ' => ' . $type;
            }
        }

        // A scan that found nothing would pass for the wrong reason.
        $this->assertArrayHasKey(FaqInterface::class, $preferences);
        $this->assertSame([], $wrong, 'Each preference must name a class that implements its interface.');
    }

    /**
     * Every interface declared under Api/, sorted.
     *
     * @return string[]
     */
    private function apiInterfaces(): array
    {
        $root       = \dirname(__DIR__, 2) . '/Api';
        $interfaces = [];

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );
        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $relative = substr($file->getPathname(), \strlen($root) + 1, -4);
            $name     = 'MageOS\\Faq\\Api\\' . str_replace('/', '\\', $relative);
            if (interface_exists($name)) {
                $interfaces[] = $name;
            }
        }
        sort($interfaces);

        return $interfaces;
    }

    /**
     * The preferences in etc/di.xml: interface => the class preferred for it, as written, which is
     * how core's ObjectManager\Config\Mapper\Dom reads them.
     *
     * @return array<string, string>
     */
    private function preferences(): array
    {
        $file = \dirname(__DIR__, 2) . '/etc/di.xml';
        $dom  = new \DOMDocument();
        $this->assertTrue($dom->load($file), $file);

        $preferences = [];
        foreach ($dom->getElementsByTagName('preference') as $preference) {
            $preferences[$preference->getAttribute('for')] = $preference->getAttribute('type');
        }

        return $preferences;
    }
}
