<?php if ($balance_manage==3) : ?>
<select class="creditappselectterm" <?=($edit==0 ? 'disabled="disabled"' : '')?>>
    <option value="School" <?=$balance_term=='School' ? 'selected="selected"' : '' ?>>School</option>
    <option value="Govt" <?=$balance_term=='Govt' ? 'selected="selected"' : '' ?>>Govt</option>
    <option value="College" <?=$balance_term=='College' ? 'selected="selected"' : '' ?>>College</option>
    <option value="Hospital" <?=$balance_term=='Hospital' ? 'selected="selected"' : '' ?>>Hospital</option>
    <option value="Business" <?=$balance_term=='Business' ? 'selected="selected"' : '' ?>>Business</option>
    <option value="Non-Profit" <?=$balance_term=='Non-Profit' ? 'selected="selected"' : '' ?>>Non-Profit</option>
</select>
<div class="icon_file creditappview <?=($edit==1 ? 'uploadappfile' : '')?>" style="margin-top: 2px;">
    <i class="fa fa-file-text"></i>
</div>
<div class="button_no">
    <div class="button_no_text">NO</div>
</div>
<span>Due:</span>
    <input type="text" class="creditappduedate" <?=($edit==0 ? 'disabled="disabled"' : '')?>
           value="<?=$credit_appdue==0 ? '' : date('m/d', $credit_appdue)?>"/>

<?php else : ?>
&nbsp;
<?php endif; ?>
