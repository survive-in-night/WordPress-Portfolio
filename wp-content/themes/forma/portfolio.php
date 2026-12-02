<?php
add_shortcode( 'forma_channels', function () {
    return '<div class="pf-circuit"><div class="pf-switch" hidden><button type="button" aria-pressed="true" data-channel="lcd">Дисплей</button><button type="button" aria-pressed="false" data-channel="touch">Сенсор</button></div><div class="pf-path lcd"><b>STM32F407</b><span>SPI2 · DMA →</span><b>ILI9488</b></div><div class="pf-path touch"><b>STM32F407</b><span>← SPI1</span><b>XPT2046</b></div></div>';
} );
