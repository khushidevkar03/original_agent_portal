<?php

trait HotelHtmlTemplateTrait
{
    public function createVoucherHTML($rlt)
    {
        return $this->renderHotelHtmlTemplate('voucher.php', $rlt);
    }

    public function createCotravVoucherHTML($rlt)
    {
        return $this->renderHotelHtmlTemplate('cotrav-voucher.php', $rlt);
    }

    public function createBillHTML($rlt)
    {
        return $this->renderHotelHtmlTemplate('bill.php', $rlt);
    }

    public function createCotravBillHTML($rlt)
    {
        return $this->renderHotelHtmlTemplate('cotrav-bill.php', $rlt);
    }

    public function createCustomVoucherHTML($rlt)
    {
        return $this->renderHotelHtmlTemplate('custom-voucher.php', $rlt);
    }

    private function renderHotelHtmlTemplate($templateFile, $rlt)
    {
        $templatePath = __DIR__ . '/templates/' . $templateFile;
        if (!is_file($templatePath)) {
            return '';
        }

        ob_start();
        $result = include $templatePath;
        $buffer = ob_get_clean();

        if ($buffer !== '') {
            return $buffer;
        }

        return is_string($result) ? $result : '';
    }
}
