<?php
declare(strict_types=1);

namespace WebServis;

use LogicException;

class CasposSaleRequest
{
    /** @var CasposItem[] */
    private array $items = [];

    public function __construct(
        public string $documentUuid,
        public float $cashPayment = 0.0,
        public float $cardPayment = 0.0,
        public float $bonusPayment = 0.0,
        public float $creditPayment = 0.0,
        public float $depositPayment = 0.0,
        public ?string $cashierName = null,
        public ?string $note = null,
        public string $currency = 'AZN'
    ) {}

    public function addItem(CasposItem $item): self
    {
        $this->items[] = $item;
        return $this;
    }

    /**
     * Ödənişlərin cəminin məhsulların ümumi dəyərinə bərabər olub-olmadığını yoxlayır (Xəta 607/611 qorunması)
     */
    public function validateBalances(): void
    {
        if (empty($this->items)) {
            throw new LogicException("Kassaya göndəriləcək çekdə ən azı bir məhsul olmalıdır.");
        }

        $totalPayments = $this->cashPayment + $this->cardPayment + $this->bonusPayment + $this->creditPayment + $this->depositPayment;
        
        $totalItemsSum = 0.0;
        foreach ($this->items as $item) {
            // Hər sətirin yekun məbləği: (Miqdar * Qiymət) - Endirim
            $lineSum = ($item->quantity * $item->salePrice) - $item->discountAmount;
            $totalItemsSum += $lineSum;
        }

        // Float fərqlərini nəzərə alaraq 2 decimal səviyyəsində qarşılaşdırırıq (epsilon = 0.01)
        if (abs(round($totalPayments, 2) - round($totalItemsSum, 2)) > 0.01) {
            throw new LogicException(
                sprintf(
                    "Maliyyə Uyğunsuzluğu! Ödənişlərin cəmi (%.2f AZN) məhsulların yekun cəminə (%.2f AZN) bərabər deyil. Kassa imtina edəcək.",
                    $totalPayments,
                    $totalItemsSum
                )
            );
        }
    }

    public function toArray(): array
    {
        // Sorğudan əvvəl mütləq daxili auditi icra edirik
        $this->validateBalances();

        $itemsArray = array_map(fn(CasposItem $item) => $item->toArray(), $this->items);

        return [
            'documentUUID'   => $this->documentUuid,
            'cashPayment'    => round($this->cashPayment, 2),
            'cardPayment'    => round($this->cardPayment, 2),
            'bonusPayment'   => round($this->bonusPayment, 2),
            'creditPayment'  => round($this->creditPayment, 2),
            'depositPayment' => round($this->depositPayment, 2),
            'items'          => $itemsArray,
            'cashierName'    => $this->cashierName,
            'note'           => $this->note,
            'currency'       => $this->currency,
        ];
    }
}