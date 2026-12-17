<div class="balancemanage_label">Balance by:</div>
<input type="radio" name="balancmanage" value="1" class="balancemanage_radio" <?=$balance_manage==1 ? 'checked="checked"' : ''?> <?=$edit==0 ? 'disabled="disabled"' : ''?>/>
<label for="balancmanage">Will update</label>
<input type="radio" name="balancmanage" value="2" class="balancemanage_radio" <?=$balance_manage==2 ? 'checked="checked"' : ''?> <?=$edit==0 ? 'disabled="disabled"' : ''?>/>
<label for="balancmanage">Prepay</label>
<input type="radio" name="balancmanage" value="3" class="balancemanage_radio" <?=$balance_manage==3 ? 'checked="checked"' : ''?> <?=$edit==0 ? 'disabled="disabled"' : ''?>/>
<label for="balancmanage">Terms</label>
<div id="balanceappmanage" class="balancemanageapp">
    <?php if ($balance_manage==3) : ?>
    <!-- 'appaproved' => $appaproved -->
    <?php $this->load->view('leadordernew/balanceapp_view',['edit'=>$edit, 'balance_term' => $balance_term, 'credit_appdue' => $credit_appdue, ]); ?>
    <?php endif;?>
</div>
