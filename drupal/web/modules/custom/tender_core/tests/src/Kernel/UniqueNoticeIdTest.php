<?php

declare(strict_types=1);

namespace Drupal\Tests\tender_core\Kernel;

use Drupal\tender_core\TenderFields;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The BOAMP notice ID is unique across tenders.
 */
#[Group('tender_core')]
#[RunTestsInSeparateProcesses]
final class UniqueNoticeIdTest extends TenderKernelTestBase {

  /**
   * A second tender with the same notice ID fails validation.
   */
  public function testDuplicateNoticeIdIsRefused(): void {
    $first = $this->createTender('26-123456');
    $this->assertCount(0, $first->validate());
    $first->save();

    $duplicate = $this->createTender('26-123456');
    $violations = $duplicate->validate()->getByField(TenderFields::NOTICE_ID);
    $this->assertCount(1, $violations);

    $other = $this->createTender('26-654321');
    $this->assertCount(0, $other->validate());
  }

  /**
   * Re-validating a saved tender does not flag its own notice ID.
   */
  public function testSavedTenderStaysValid(): void {
    $tender = $this->createTender('26-777777');
    $tender->save();
    $this->assertCount(0, $tender->validate());
  }

}
