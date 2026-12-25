<?php

namespace Tests\Modules\IAM\Architecture;

final class IAMLayerDependencyTest extends IamArchitectureTestCase
{
    public function test_application_layer_does_not_depend_on_presentation_layer(): void
    {
        $violations = $this->matchingFiles(
            'app/Modules/IAM/Application',
            ['use App\\Modules\\IAM\\Presentation\\', 'namespace App\\Modules\\IAM\\Presentation\\']
        );

        self::assertSame([], $violations, 'Application layer must not depend on Presentation layer.');
    }

    public function test_domain_layer_does_not_depend_on_infrastructure_layer(): void
    {
        $violations = $this->matchingFiles(
            'app/Modules/IAM/Domain/Contracts',
            ['use App\\Modules\\IAM\\Infrastructure\\', 'namespace App\\Modules\\IAM\\Infrastructure\\']
        );

        self::assertSame([], $violations, 'Domain contract layer must not depend on Infrastructure layer.');
    }

    /**
     * @param array<int, string> $needles
     * @return array<int, string>
     */
    private function matchingFiles(string $relativeDirectory, array $needles): array
    {
        $violations = [];

        foreach ($this->phpFiles($relativeDirectory) as $file) {
            $contents = file_get_contents($file);

            foreach ($needles as $needle) {
                if ($contents !== false && str_contains($contents, $needle)) {
                    $violations[] = $file;
                    break;
                }
            }
        }

        sort($violations);

        return $violations;
    }
}
