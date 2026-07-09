<?php
declare(strict_types=1);

namespace WebServis;

class CasposItem
{
    public string $name;

    public function __construct(
        string $name,
        public string $code,
        public float $quantity,
        public float $salePrice,
        public float $purchasePrice = 0.0,
        public int $codeType = 1,
        public int $quantityType = 1,
        public int $vatType = 1,
        public float $discountAmount = 0.0,
        public ?string $itemUuid = null,
        public array $markingCodes = []
    ) {
        // Xəta 1206 və 635-in qarşısını almaq üçün adın təmizlənməsi və kəsilməsi
        $this->name = $this->sanitizeName($name);

        if ($this->itemUuid === null) {
            $this->itemUuid = bin2hex(random_bytes(16));
        }
    }

    private function sanitizeName(string $name): string
    {
        // Kassa aparatında JSON-u və ya daxili SQL-i sıradan çıxara biləcək simvolların təmizlənməsi
        $cleanName = str_replace(['"', "'", '\\', '/', '{', '}', '[', ']', '<', '>', '`'], '', $name);
        
        // UTF-8 təhlükəsiz şəkildə maksimum 40 simvolla məhdudlaşdırırıq (Kassa printeri və API limiti üçün)
        return mb_substr(trim($cleanName), 0, 40, 'UTF-8');
    }

    public function toArray(): array
    {
        return [
            'name'           => $this->name,
            'code'           => $this->code,
            'quantity'       => round($this->quantity, 3),
            'salePrice'      => round($this->salePrice, 2),
            'purchasePrice'  => round($this->purchasePrice, 2),
            'codeType'       => $this->codeType,
            'quantityType'   => $this->quantityType,
            'vatType'        => $this->vatType,
            'itemUuid'       => $this->itemUuid,
            'discountAmount' => round($this->discountAmount, 2),
            'markingCodes'   => $this->markingCodes,
        ];
    }
}