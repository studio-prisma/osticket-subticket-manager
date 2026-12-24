<?php

require_once dirname(__DIR__) . '/bootstrap.php';

use PHPUnit\Framework\TestCase;
use SubticketManager\UI\PanelRenderer;

/**
 * A long list of child tickets starts collapsed; the summary names the open ones.
 */
class CollapsibleChildrenTest extends TestCase
{
    private function panel(int $count, array $states = []): string
    {
        $children = [];
        for ($i = 1; $i <= $count; $i++) {
            $children[] = [
                'id' => $i,
                'number' => '10000' . $i,
                'subject' => 'Child <b>' . $i . '</b>',
                'status' => 'Some status',
                'state' => $states[$i - 1] ?? 'closed',
                'created' => '2026-01-01 00:00:00',
            ];
        }

        return (new PanelRenderer('/plugin'))->render(99, null, $children, 'token');
    }

    public function testThreeChildrenStayAPlainList(): void
    {
        $html = $this->panel(3);

        $this->assertStringNotContainsString('<details', $html);
        $this->assertSame(3, substr_count($html, 'class="child-item"'));
    }

    public function testFourChildrenStartCollapsedAndAreAllInside(): void
    {
        $html = $this->panel(4);

        $this->assertStringContainsString('<details class="children-details"><summary>', $html);
        $this->assertStringNotContainsString('<details class="children-details" open', $html);
        $inside = substr($html, strpos($html, '</summary>'), strpos($html, '</details>') - strpos($html, '</summary>'));
        $this->assertSame(4, substr_count($inside, 'class="child-item"'));
        $this->assertSame(4, substr_count($inside, 'data-action="unlink-child"'));
        $this->assertStringNotContainsString('create-child', $inside);
        $this->assertStringNotContainsString('<b>', $inside);
    }

    public function testSummaryCountsOnlyTicketsWithStateOpen(): void
    {
        $html = $this->panel(5, ['open', 'closed', 'open', 'archived', null]);

        $this->assertStringContainsString('<strong>5 child tickets</strong>', $html);
        $this->assertStringContainsString('>2 open</span></summary>', $html);
    }

    public function testStateIsReadFromTheStatus(): void
    {
        reset_test_db_queries();
        (new SubticketManager\Hierarchy\HierarchyService())->getChildren(1);

        $queries = array_column($GLOBALS['__test_db_queries'], 'query');
        $this->assertCount(1, $queries);
        $this->assertStringContainsString('s.state as state', $queries[0]);
    }
}
