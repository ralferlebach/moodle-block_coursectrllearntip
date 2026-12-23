<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace block_coursectrllearntip;

#[\PHPUnit\Framework\Attributes\CoversNothing]
/**
 * Installation and identity of the plugin (issue #1): component, dependency, capabilities,
 * languages and no leftovers of the copied block_coursectrl scaffold.
 *
 * @package    block_coursectrllearntip
 * @category   test
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class plugin_test extends \advanced_testcase {
    /**
     * Plugin metadata from version.php as installed.
     */
    public function test_metadata(): void {
        global $CFG;
        $info = \core_plugin_manager::instance()->get_plugin_info('block_coursectrllearntip');
        $this->assertNotNull($info);
        $this->assertSame('blocks/coursectrllearntip', substr($info->rootdir, -strlen('blocks/coursectrllearntip')));
        $plugin = new \stdClass();
        include($CFG->dirroot . '/blocks/coursectrllearntip/version.php');
        $this->assertSame('block_coursectrllearntip', $plugin->component);
        $this->assertSame(MATURITY_ALPHA, $plugin->maturity);
        // Release designation set by the owner; the maturity stays alpha until the owner changes it.
        $this->assertSame('1.0.0', $plugin->release);
        $this->assertSame([405, 503], $plugin->supported);
        $this->assertArrayHasKey('local_coursectrl', $plugin->dependencies);
        $local = \core_plugin_manager::instance()->get_plugin_info('local_coursectrl');
        $this->assertGreaterThanOrEqual($plugin->dependencies['local_coursectrl'], (int) $local->versiondisk);
        $this->assertSame((int) $plugin->version, (int) $info->versiondb);
    }

    /**
     * Capabilities exist with the intended archetypes.
     */
    public function test_capabilities(): void {
        $this->resetAfterTest();
        $caps = get_all_capabilities();
        $names = array_column($caps, 'name');
        $this->assertContains('block/coursectrllearntip:addinstance', $names);
        $this->assertContains('block/coursectrllearntip:view', $names);
        $student = get_archetype_roles('student');
        $teacher = get_archetype_roles('editingteacher');
        $syscontext = \context_system::instance();
        $this->assertSame(CAP_ALLOW, (int) get_default_capabilities('student')['block/coursectrllearntip:view']);
        $this->assertArrayNotHasKey('block/coursectrllearntip:addinstance', get_default_capabilities('student'));
        $this->assertSame(CAP_ALLOW, (int) get_default_capabilities('editingteacher')['block/coursectrllearntip:addinstance']);
        $this->assertNotEmpty($student);
        $this->assertNotEmpty($teacher);
        $this->assertNotNull($syscontext);
    }

    /**
     * No symbol of the copied block_coursectrl scaffold remains.
     */
    public function test_no_scaffold_leftovers(): void {
        global $CFG;
        $root = $CFG->dirroot . '/blocks/coursectrllearntip';
        $this->assertFileDoesNotExist($root . '/block_coursectrl.php');
        $this->assertFileDoesNotExist($root . '/lang/en/block_coursectrl.php');
        $this->assertFileDoesNotExist($root . '/tests/stub_test.php');
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $path = $file->getPathname();
            if ($file->getExtension() !== 'php' || str_contains($path, '/tests/') || str_contains($path, '/tools/')) {
                continue;
            }
            $this->assertDoesNotMatchRegularExpression(
                '/block_coursectrl\b(?!learntip|dates)/',
                file_get_contents($path),
                $path
            );
        }
    }

    /**
     * The upgrade function follows the core naming convention.
     */
    public function test_upgrade_function(): void {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/coursectrllearntip/db/upgrade.php');
        $this->assertTrue(function_exists('xmldb_block_coursectrllearntip_upgrade'));
        $this->assertTrue(xmldb_block_coursectrllearntip_upgrade(0));
    }

    /**
     * English and German define the same strings.
     */
    public function test_language_completeness(): void {
        $en = self::lang_strings('en');
        $de = self::lang_strings('de');
        $this->assertSame(array_keys($en), array_keys($de));
        $this->assertSame('Learn Tip', $en['pluginname']);
    }

    /**
     * Read the raw string array of one language file of this plugin.
     *
     * @param string $lang Language code.
     * @return array<string, string>
     */
    private static function lang_strings(string $lang): array {
        global $CFG;
        $string = [];
        include($CFG->dirroot . '/blocks/coursectrllearntip/lang/' . $lang . '/block_coursectrllearntip.php');
        return $string;
    }
}
