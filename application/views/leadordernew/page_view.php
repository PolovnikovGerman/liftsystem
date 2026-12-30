<div class="neworder_body">
    <div class="neworder_left <?=$brand=='SR' ? 'relievers' : ''?>">
        <div id="neworder_header" class="neworder_page_header">
            <?=$header?>
        </div>
        <div class="neworder_column1">
            <div class="ord_block ordblock_details">
                <div class="ordblock_tab">Order Details</div>
                <div class="ordblock_body">
                    <div class="orddetails_row">
                        <?=$messages_view?>
                    </div>
                    <div class="orddetails_row">
                        <div class="orddtls_contacts">
                            <div class="orddtls_subtitle">CONTACTS</div>
                            <div class="orddtls_contactsbox">
                                <div class="tbl_contacts">
                                    <div class="tblconts_tr tblconts_header">
                                        <div class="tblconts_td tblconts_name">
                                            <div class="tblconts_subtitle">Name:</div>
                                        </div>
                                        <div class="tblconts_td tblconts_phone">
                                            <div class="tblconts_subtitle">Telephone:</div>
                                        </div>
                                        <div class="tblconts_td tblconts_email">
                                            <div class="tblconts_subtitle">Email:</div>
                                        </div>
                                        <div class="tblconts_td tblconts_boxes">
                                            <div class="tblconts_subtitle">Art</div>
                                        </div>
                                        <div class="tblconts_td tblconts_boxes">
                                            <div class="tblconts_subtitle">Inv</div>
                                        </div>
                                        <div class="tblconts_td tblconts_boxes">
                                            <div class="tblconts_subtitle">Trk</div>
                                        </div>
                                    </div>
                                    <div id="ordercontacts_table" style="width: 100%">
                                        <?=$contacts?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="orddetails_row">
                        <div class="orddtls_items">
                            <div class="orddtls_subtitle">ITEMS</div>
                            <div class="table_items">
                                <div class="tblitems_tr tblitems_header">
                                    <div class="tblitems_td tblitems_item">Item#</div>
                                    <div class="tblitems_td tblitems_descript">Description</div>
                                    <div class="tblitems_td tblitems_color">Color</div>
                                    <div class="tblitems_td tblitems_qty">Qty</div>
                                    <div class="tblitems_td tblitems_each">Each</div>
                                    <div class="tblitems_td tblitems_subtotal">Sub-total</div>
                                </div>
                                <div class="orderitemsarea" id="orderitemsarea"><?=$itemsview?></div>
                            </div>
                            <div class="items_footer">
                                <div class="itemsfooter_message">
                                    <label for="invoice_message">Add’l message to appear on invoice:</label>
                                    <textarea class="ordercommondata" name="invoice_message" data-field="invoice_message" data-entity="order" <?=$edit==0 ? 'readonly' : ''?>><?=$order['invoice_message']?></textarea>
                                </div>
                                <div class="itemsfooter_discounts">
                                    <div class="inpts_row">
                                        <div class="itemsfooter_inpts">
                                            <input type="text" name="misc_charge1" class="ordercommondata" data-entity="order" data-field="mischrg_label1" <?=$edit==0 ? 'readonly="readonly"' : ''?> placeholder="Misc Charge" value="<?=$order['mischrg_label1']?>"/>
                                        </div>
                                        <div class="itemsfooter_inptsprice">
                                            <div class="inptsprice_box <?=$edit==0 ? 'viewdata' : ''?>">
                                                <?php if ($edit==0) : ?>
                                                    <?=MoneyOutput($order['mischrg_val1'])?>
                                                <?php else: ?>
                                                    <input type="text" name="mischrg_val1" class="orderfindata" data-entity="order" data-field="mischrg_val1" placeholder="Misc Charge" value="<?=$order['mischrg_val1']?>"/>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="inpts_row">
                                        <div class="itemsfooter_inpts">
                                            <input type="text" name="misc_charge2" class="ordercommondata" data-entity="order" data-field="mischrg_label2" <?=$edit==0 ? 'readonly="readonly"' : ''?> placeholder="Misc Charge" value="<?=$order['mischrg_label2']?>">
                                        </div>
                                        <div class="itemsfooter_inptsprice">
                                            <div class="inptsprice_box <?=$edit==0 ? 'viewdata' : ''?>">
                                                <?php if ($edit==0) : ?>
                                                    <?=MoneyOutput($order['mischrg_val2'])?>
                                                <?php else: ?>
                                                    <input type="text" name="mischrg_val2" class="orderfindata" data-entity="order" data-field="mischrg_val2" placeholder="Misc Charge" value="<?=$order['mischrg_val2']?>"/>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="inpts_row">
                                        <div class="itemsfooter_inpts">
                                            <input type="text" name="discount_label" class="ordercommondata" data-entity="order" data-field="discount_label" <?=$edit==0 ? 'readonly="readonly"' : ''?> placeholder="Courtesy Discount" value="<?=$order['discount_label']?>">
                                        </div>
                                        <div class="itemsfooter_inptsprice">
                                            <div class="inptsprice_box <?=$edit==0 ? 'viewdata' : ''?>">
                                                <?php if ($edit==0) : ?>
                                                    <?=MoneyOutput($order['discount_val'])?>
                                                <?php else : ?>
                                                    <input type="text" name="discount_val" class="orderfindata" data-entity="order" data-field="discount_val" placeholder="Discount" value="<?=$order['discount_val']?>"/>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="item_subtotal">
                                <div class="itemsubtotal_price"><?=empty($order['item_subtotal']) ? '&nbsp;' : MoneyOutput($order['item_subtotal'])?></div>
                                <div class="itemsubtotal_txt">Item Sub-total:</div>
                            </div>
                        </div>
                    </div>
                    <div class="orddetails_row">
                        <div class="orddtls_shiptax">
                            <div class="orddtls_subtitle">SHIPPING & TAX</div>
                            <!-- Ship and Tax -->
                            <div class="shiptax_body">
                                <?=$shiptaxview?>
                            </div>
                        </div>
                    </div>
                    <div class="orddetails_row">
                        <div class="orddtls_dates">
                            <div class="ord_shipdate">
                                <div class="ord_datetitle">Ship Date:</div>
                                <div class="ord_datebox" data-fld="out_shipdate">
                                <?php if ($edit==0) : ?>
                                    <?=$shipping['out_shipdate']?>
                                <?php else: ?>
                                    <?php if ($usrdat['user_role']=='masteradmin') : ?>
                                        <input class="ord_datebox" data-fld="shipdate" id="shipdate" value="<?=empty($shipping['shipdate']) ? '' : date('m/d/Y', $shipping['shipdate'])?>"/>
                                    <?php else : ?>
                                        <?=$shipping['out_shipdate']?>
                                    <?php endif; ?>
                                <?php endif; ?>
                                </div>
                            </div>
                            <div class="ord_arrivaldate">
                                <div class="ord_datetitle">Arrival Date:</div>
                                <div class="ord_datebox" data-fld="out_arrivedate">
                                    <?php if ($edit==0) : ?>
                                        <?=$shipping['out_arrivedate']?>
                                    <?php else: ?>
                                        <?php if ($usrdat['user_role']=='masteradmin') : ?>
                                            <input class="ord_datebox" data-fld="arrive_date" id="arrive_date" value="<?=empty($shipping['arrive_date']) ? '' : date('m/d/Y', $shipping['arrive_date'])?>"/>
                                        <?php else : ?>
                                            <?=$shipping['out_arrivedate']?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="ord_eventdate">
                                <div class="ord_datetitle">Event Date:</div>
                                <?php if ($edit==0) : ?>
                                <div class="ord_datebox" data-fld="out_eventdate"><?=$shipping['out_eventdate']?></div>
                                <?php else: ?>
                                    <div class="ord_datebox">
                                        <!--  data-fld="out_eventdate" -->
                                        <input class="ord_datebox" data-fld="event_date" id="event_date" value="<?=empty($shipping['event_date']) ? '' : date('m/d/Y', $shipping['event_date'])?>">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="orddtls_ordtotal">
                            <div class="ordtotal_title">ORDER TOTAL:</div>
                            <div class="ordtotal_price"><?=MoneyOutput($order['revenue'])?></div>
                        </div>
                    </div>
<!--                    <div class="orddetails_row">-->
<!--                    </div>-->
                </div>
            </div>
        </div>
        <div class="neworder_column2">
            <div class="ord_block ordblock_artapproval">
                <div class="ordblock_tab">Art Approval</div>
                <div class="ordblock_body">
                    <div class="artapprvl_row">
                        <div class="artapprvl_subtitle">Artwork:</div>
                        <div class="artapprvl_blankrush">
                            <div class="artapprvl_blank">
                                <!-- //$edit==0 ? 'disabled="disabled"' : '' -->
                                <input id="checkorderblank" type="checkbox" class="" <?=$order['order_blank']==1 ? 'checked' : ''?> disabled="disabled"/>
                                <label for="checkorderblank">blank</label>
                            </div>
                            <div class="artapprvl_rush">
                                <input id="checkorderrush" type="checkbox" class="ordercommondatachk" <?=$order['order_rush']==1 ? 'checked' : ''?> <?=$edit==0 ? 'disabled="disabled"' : ''?>>
                                <label for="checkorderrush">rush</label>
                            </div>
                        </div>
                    </div>
                    <div class="artapprvl_row">
                        <div class="artapprvl_instructitle">Instuctions:</div>
                        <div class="artapprvl_templates">
                            <div class="templates_title">Templates:</div>
                            <div class="templatebox">
                                <div class="templatebox_icon master" data-url="<?=$empty_url?>" data-title="<?=$empty_title?>">
                                    <img src="/img/leadorder/file-alt-green.svg">
                                </div>
                                <div class="templatebox_text">Master</div>
                            </div>
                            <!-- URL for Item AI -->
                            <div class="templatebox">
                                <div class="templatebox_icon">
                                    <img src="/img/leadorder/file-alt-green.svg">
                                </div>
                                <div class="templatebox_text">Item</div>
                            </div>
                        </div>
                    </div>
                    <div class="artapprvl_row">
                        <div class="artapprvl_instrucbox">
                            <textarea <?=$edit==0 ? 'readonly' : ''?>><?=$artwork['artwork_note']?></textarea>
                        </div>
                    </div>
                    <?php if ($artwork['weborder']) : ?>
                        <div class="artapprvl_row">
                            <div class="artapprvl_colors">Colors: <?=$artwork['artcolors']?></div>
                            <div class="artapprvl_font">Font: <?=$artwork['artfonts']?></div>
                        </div>
                    <?php else : ?>
                        <div class="artapprvl_row">
                            <div class="artapprvl_colors">Colors: </div>
                            <div class="artapprvl_font">Font: </div>
                        </div>
                    <?php endif; ?>
                    <div class="artapprvl_row">
                        <div class="artapprvl_subtitle">Art:</div>
                        <div class="artapprvl_art">
                            <div class="art_header">
                                <span class="artheader_original">Original:</span>
                                <span class="artheader_vector">Vector:</span>
                            </div>
                            <div class="art_boxes" id="order_art_boxes">
                                <?=$artlocatview?>
                            </div>
                        </div>
                    </div>
                    <div class="artapprvl_row">
                        <div class="artapprvl_proofs">
                            <!-- Art Proofs -->
                            <?=$proofsview?>
                        </div>
                    </div>
                    <div class="artapprvl_row"></div>
                </div>
            </div>
            <div class="ord_block ordblock_payment">
                <div class="ordblock_tab <?=$brand=='SR' ? 'relievers' : ''?>">Payment</div>
                <div class="ordblock_body <?=$brand=='SR' ? 'relievers' : ''?>">
                    <?=$paymentsview?>
                </div>
            </div>
        </div>
    </div>
    <div class="neworder_right <?=$brand=='SR' ? 'relievers' : ''?>">
        <div class="neworder_close">
            <span aria-hidden="true">×</span>
        </div>
        <div class="neworder_column3">
            <div class="ord_block ordblock_fulfillment">
                <div class="ordblock_fullfilment_title">Fulfillment</div>
                <div class="ordblock_body_fullfilment">
                    <div class="fulflm_row">
                        <div class="fulfillmentblock"><?=$fullfilm_history?></div>
                    </div>
                    <div class="fulflm_row" id="ordertotalprofit"><?=$profitview?></div>
                    <div class="fulflm_row"><?=$clayprevview?></div>
                    <div class="fulflm_row">
                        <div class="fulflm_shipping" id="trackcodesarea">
                            <?=$trackingview?>
                        </div>
                    </div>
                    <div class="fulflm_row"></div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="sendnotification" id="sendnotification">
    <div class="sendnotification_close">
        <span aria-hidden="true">×</span>
    </div>
    <div id="sendnotification_body"></div>
</div>
<div class="orderitem_inventoryview"></div>
<div class="imprintdetails_popup"></div>
<div class="historydataview"></div>
<div class="sendcheckoutnotificationarea">
    <div class="sendcheckoutnotificationclosewin">
        <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" xml:space="preserve" version="1.1" style="shape-rendering:geometricPrecision;text-rendering:geometricPrecision;image-rendering:optimizeQuality;" viewBox="0 0 847 847" x="0px" y="0px" fill-rule="evenodd" clip-rule="evenodd"><g><path class="btn-closemodal-svg" d="M423 592l-196 196c-110,111 -279,-58 -169,-169l196 -196 -196 -196c-110,-110 59,-279 169,-169l196 196 196 -196c111,-110 280,59 169,169l-196 196 196 196c111,111 -58,280 -169,169l-196 -196z"></path></g></svg>
    </div>
    <div class="sendcheckoutnotificationcontent">&nbsp;</div>
</div>
<div class="shipcostwarningarea">
    <div class="artpopupclosewin" id="shipcostwarningareaclose">
        <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" xml:space="preserve" version="1.1" style="shape-rendering:geometricPrecision;text-rendering:geometricPrecision;image-rendering:optimizeQuality;" viewBox="0 0 847 847" x="0px" y="0px" fill-rule="evenodd" clip-rule="evenodd"><g><path class="btn-closemodal-svg" d="M423 592l-196 196c-110,111 -279,-58 -169,-169l196 -196 -196 -196c-110,-110 59,-279 169,-169l196 196 196 -196c111,-110 280,59 169,169l-196 196 196 196c111,111 -58,280 -169,169l-196 -196z"></path></g></svg>
    </div>
    <div class="confirmshipcost_container">&nbsp;</div>
</div>
