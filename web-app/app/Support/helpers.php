<?php

if (! function_exists('rupiah')) {
    /**
     * Format nominal angka ke gaya Indonesia standar: Rp.10.000, Rp.100.000, Rp.1.000.000
     */
    function rupiah(int|float|null $amount, bool $signed = false): string
    {
        $val = (int) round((float) ($amount ?? 0));
        $abs = number_format(abs($val), 0, ',', '.');

        if ($signed) {
            if ($val > 0) {
                return '+Rp.' . $abs;
            }
            if ($val < 0) {
                return '-Rp.' . $abs;
            }
            return 'Rp.0';
        }

        return ($val < 0 ? '-Rp.' : 'Rp.') . $abs;
    }
}
