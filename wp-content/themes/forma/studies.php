<?php
// Graphics are theme components; the accompanying page copy is editable in blocks.
add_shortcode( 'forma_study', function ( $attrs ) {
    $mode = $attrs['mode'] ?? '';
    ob_start();
    switch ( $mode ) {
        case 'afisha-art': ?>
            <div class="print-art" aria-hidden="true"><div class="print-word">Форма</div><div class="print-wheel"></div><small>ШЕЛКОГРАФИЯ / ДВА СЛОЯ</small></div>
        <?php break;
        case 'lab-art': ?>
            <div class="scope"><div class="scope-label">OSC / XY <span>Входной сигнал</span></div>
            <svg viewBox="0 0 640 340" role="img" aria-label="Пространственная фигура из периодических кривых">
            <?php for ( $row = 0; $row < 32; $row++ ) {
                $points = array();
                for ( $i = 0; $i <= 180; $i++ ) {
                    $a = $i * M_PI / 90;
                    $points[] = round(320 + (148 + 45*cos(3*$a + $row*.07))*cos($a) + ($row-16)*3,1) . ',' . round(168 + (88 + 36*cos(3*$a+$row*.07))*sin($a) + ($row-16)*2,1);
                }
                echo '<polyline points="' . esc_attr(implode(' ', $points)) . '" />';
            } ?></svg><small>Перемещайте указатель по сигналу</small></div>
        <?php break;
        case 'journal-art': ?>
            <div class="folio" aria-hidden="true"><span>Из записной книжки</span><i>а</i><b>а.</b><small>ФОРМА &nbsp; / &nbsp; ТИПОГРАФИКА</small></div>
        <?php break;
        case 'afisha': ?>
            <div class="press"><div class="proof"><strong>Свободная<br>форма</strong><i aria-hidden="true">✳</i></div><label class="control" hidden>Ширина плаката <input type="range" min="45" max="100" value="100"><output></output></label></div>
        <?php break;
        case 'lab': ?>
            <div class="meter"><svg viewBox="0 0 600 120" preserveAspectRatio="none" role="img" aria-label="График интервалов между кадрами"><polyline points="0,118 600,118"/></svg><button hidden type="button">Записать 3 секунды</button> <output aria-live="polite"></output></div>
        <?php break;
        case 'journal': ?>
            <div class="layers"><div class="specimen" data-layer="0"><em>Поля</em><span>Свободное место направляет взгляд к заголовку.</span><b>Читать дальше</b></div><div class="switches" hidden><?php foreach ( array('Сетка','Текст','Действие') as $label ) { echo '<button type="button">'.esc_html($label).'</button>'; } ?></div><output aria-live="polite">Две колонки делят разворот между заголовком и пояснением.</output></div>
        <?php break;
    }
    return ob_get_clean();
} );
