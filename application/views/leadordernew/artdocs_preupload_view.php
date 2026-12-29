<input type="hidden" id="uploadsessiondod" value="<?=$session?>"/>
<div class="datarow">
    <div class="artdocupload_title"><?=$title?></div>
</div>
<?php foreach ($docs as $doc): ?>
<div class="datarow">
    <div class="preloaddocname truncateoverflowtext" title="<?=$doc['doc_source']?>"><?=$doc['doc_source']?></div>
    <div class="preloaddocoption">
        <?php $optionchr = 65; ?>
        <select name="docoption" class="uploaddocsection" data-artdoc="<?=$doc['artwork_doc_id']?>">
            <?php for ($i=0; $i<16; $i++) : ?>
                <option value="<?=chr($optionchr+$i)?>" <?=chr($optionchr+$i)==$doc['doc_option'] ? 'selected="selected"' : ''?>>Option <?=chr($optionchr+$i)?></option>
            <?php endfor; ?>
        </select>
    </div>
</div>
<?php endforeach; ?>
<div class="datarow">
    <div class="preloaddocsave">Save</div>
</div>
