var boxid;
var url;
var timerId;
var timeout=10000;
var timeoutlock=60000;
var updorders = 0;

function navigation_init() {
    // close
    init_closebutton();
    // new scrolls
    init_leadorderparts_scrolls();
    // Orders Navigations
    $(".btnsbox-button.prevorder").unbind('click').click(function () {
        if ($(this).hasClass("unactive")) {
        } else {
            var order = $(this).data('order');
            order_navigate(order);
        }
    });
    $(".btnsbox-button.nxtorder").unbind('click').click(function () {
        if ($(this).hasClass("unactive")) {
        } else {
            var order = $(this).data('order');
            order_navigate(order);
        }
    });
    // Show PDF invoice
    $(".btnsbox-button.viewpdf").unbind('click').click(function(){
        if ($(this).hasClass("unactive")) {
        } else {
            var params=new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            var url="/leadordernew/prepare_invoice";
            $.post(url,params, function(response){
                if (response.errors=='') {
                    var newWin = window.open(response.data.docurl,"Invoice","width=800,height=580,top=120,left=320,resizable=yes,scrollbars=yes,status=yes");
                } else {
                    show_error(response)
                }
            },'json');
        }
    });
    $(".btnsbox-button.sendpdf").unbind('click').click(function(){
        if ($(this).hasClass('unactive')) {
        } else {
            prepare_send_invoice();
        }
    });
    // Show inventory
    $(".inventorycolorshow").unbind('click').click(function () {
        var params = new Array();
        params.push({name: 'item_id', value: $(this).data('item')});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url = '/leadordernew/showinventory';
        $.post(url, params, function (response){
            if (response.errors=='') {
                $(".orderitem_inventoryview").empty().html(response.data.content);
                $(".orderitem_inventoryview").show();
                $(".orderitem_inventoryview_close").unbind('click').click(function (){
                    $(".orderitem_inventoryview").hide();
                });
            } else {
                show_error(response);
            }
        },'json');
    });
    // Clay Preview tabs
    init_claypreview_tabs();
    init_copyaddresses(0);
    init_fulfillment_history();
    // Art Locations , proofs, history
    init_artdata_show();
    // Payment init
    init_payment_links();
    // Init Ship / bill address
    $(".shipdocs_link").unbind('click').click(function () {
        $(".shipdocview").show();
        // Close button
        $(".shipdocscloseview").unbind('click').click(function () {
            $(".shipdocview").hide();
            navigation_init();
        });
        $(".shipdocviewdoc").unbind('click').click(function (){
            var lnkurl = $(this).data('link');
            var srcname = $(this).data('source');
            openai(lnkurl, srcname);
        });
    });
    // Show details for multi ship address
    $("div.viewmultishipdetails").unbind('click').click(function(){
        var params= new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'edit', value: 0});
        params.push({name: 'manage', value: 0});
        var url="/leadordernew/multishipview";
        $.post(url,params, function(response){
            if (response.errors=='') {
                $("#modalMultishipOrder").find('div.modal-body').empty().html(response.data.content);
                $("#modalMultishipOrder").modal({backdrop: 'static', keyboard: false, show: true});
                $("#modalMultishipOrder").on('hidden.bs.modal', function (e) {
                    $(document.body).addClass('modal-open');
                })
            } else {
                show_error(response);
            }
        },'json');
    });
    // Duplicate order
    $(".duplicateorder").unbind('click').click(function () {
        if ($(this).hasClass("unactive")) {
        } else {
            var params=new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'current_page', value: $("#currentpage").val()});
            var url="/leadordernew/leadorder_dublicate";
            $("#loader").show();
            $.post(url,params,function(response){
                if (response.errors=='') {
                    // $("#pop_content").empty().html(response.data.content);
                    $("#modalLeadOrder").find('div.modal-body').empty().html(response.data.content);
                    clearTimeout(timerId);
                    init_onlineleadorder_edit();
                    init_rushpast();
                    setTimeout(leadordernewitem, 500);
                    $("#loader").hide();
                } else {
                    $("#loader").hide();
                    show_error(response);
                }
            },'json');
        }
    });
    // Edit order
    $(".btnsbox-btnedit").unbind('click').click(function () {
        edit_currentorder();
    })
}

function init_closebutton() {
    $(".neworder_close").unbind("click").click(function () {
        $("#modalLeadOrder").modal("hide");
        clearTimeout(timerId);
        if ($("input#currentpage").length>0) {
            var callpage=$("input#currentpage").val();
            if (callpage=='artorderlist') {
                $("#orderlist").show();
                if (parseInt(updorders)==0) {
                } else {
                    // init_orders();
                }
            } else if (callpage=='art_tasks') {
                $("#taskview").show();
                if (parseInt(updorders)==0) {
                } else {
                    init_tasks_management();
                    init_tasks_page();
                }
            } else if (callpage=='orderslist') {
                // Orders list
                if (parseInt(updorders)==0) {
                } else {
                    // search_leadorders();
                }
            } else if (callpage=='profitlist') {
                if (parseInt(updorders)==0) {
                } else {
                    // search_profit_data();
                }
            } else if (callpage=='accrecive') {
                if (parseInt(updorders)==0) {
                } else {
                    init_accounts_receivable();
                }
            } else if (callpage=='pooverview') {
                // PO Overview
                if (parseInt(updorders)==0) {
                } else {
                    init_pooverview();
                }
            }
        }
    });
    if ($(".btnsbox-btnsave").length > 0) {
        $(".btnsbox-btnsave").unbind('click').click(function () {
            save_leadorderdata();
        })
    }
}

function init_leadorderparts_scrolls() {
    if ($("#orddtls_historybox").length>0) {
        new SimpleBar(document.getElementById('orddtls_historybox'), {autoHide: false});
    }
    // new SimpleBar(document.getElementById('ordercontacts_table'), {autoHide: false});
    if ($("#artlocationsarea").length>0) {
        new SimpleBar(document.getElementById('artlocationsarea'), {autoHide: false});
    }
    new SimpleBar(document.getElementById('trackcodesarea'), {autoHide: false});
    $('div.claymodels_optn_box').each(function () {
        boxid = $(this).attr('id');
        new SimpleBar(document.getElementById(boxid), {autoHide: false});
    });
    $('div.previewpict_optn_box').each(function () {
        boxid = $(this).attr('id');
        new SimpleBar(document.getElementById(boxid), {autoHide: false});
    });
    $(".artproofs_optn").find('div.optn_box').each(function () {
        boxid = $(this).attr('id');
        new SimpleBar(document.getElementById(boxid), {autoHide: false});
    })
    if ($("#shiptax_bodyleftmultiple").length > 0) {
        new SimpleBar(document.getElementById('shiptax_bodyleftmultiple'), {autoHide: false});
    }
    new SimpleBar(document.getElementById('orderitemsarea'), {autoHide: false});
    if ($(".btboxtable_body").length > 0) {
        $(".btboxtable_body").each(function () {
            boxid = $(this).attr('id');
            new SimpleBar(document.getElementById(boxid), {autoHide: false});
        })
    }
    if ($("#claymodelshistory").length > 0) {
        new SimpleBar(document.getElementById('claymodelshistory'), {autoHide: false});
    }
    if ($("#previewpicshistoryview").length > 0) {
        new SimpleBar(document.getElementById('previewpicshistoryview'), {autoHide: false});
    }
    if ($("#leadorderpaymentbox").length > 0) {
        new SimpleBar(document.getElementById('leadorderpaymentbox'), {autoHide: false})
    }
}

// Switch Clay / Preview Tabs
function init_claypreview_tabs() {
    // Change tab
    $(".leadorderclaytab").unbind('click').click(function () {
        if ($(this).hasClass("active")) {
        } else {
            $(".leadorderpreviewtab").removeClass("active");
            $(".leadorderpreviewcontent").removeClass("active");
            $(".leadorderclaytab").addClass("active");
            $(".leadorderclaycontent").addClass("active");
        }
    });
    $(".leadorderpreviewtab").unbind('click').click(function () {
        if ($(this).hasClass("active")) {
        } else {
            $(".leadorderclaytab").removeClass("active");
            $(".leadorderclaycontent").removeClass("active");
            $(".leadorderpreviewtab").addClass("active");
            $(".leadorderpreviewcontent").addClass("active");
        }
    })
    // Click claymodel
    $(".claymodelname").unbind('click').click(function () {
        var link = $(this).data('link');
        var title = $(this).data('title');
        openai(link, title);
    });
    // Click preview
    $(".previewpicname").unbind('click').click(function () {
        var link = $(this).data('link');
        var title = $(this).data('title');
        openai(link, title);
    });
    // Add Clay model
    $(".claymodels_addoptn").unbind('click').click(function (){
        var url="/leadordernew/artdocsupload_prepare";
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'arttype', value: 'claymodels'});
        $.post(url, params, function(response){
            if (response.errors=='') {
                $(".proofdocsupload_container").empty().html(response.data.content);
                $(".proofdocsuploads").show();
                init_claymodel_upload();
                update_locperiod(response)
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    // Remove Clay model
    $(".claydoc_remove").unbind('click').click(function (){
        var msg = 'Remove Clay Model '+$(this).data('clayname')+'?';
        if (confirm(msg)==true) {
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'section', value: $(this).data('section')});
            params.push({name: 'claydoc', value: $(this).data('claydoc')});
            var url='/leadordernew/artclay_remove';
            $.post(url, params, function(response){
                if (response.errors=='') {
                    $("#claydocsviewarea").empty().html(response.data.content);
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Approve / Redo
    $(".claymodels_optn_star").unbind('click').click(function (){
        var newappr = 1;
        if ($(this).hasClass("approved")) {
            newappr = 0;
        }
        var section = $(this).data('section');
        var msg = 'Approve Clay Option '+section+'?';
        if (newappr == 0) {
            msg = 'Redo Approving Clay Option '+section+'?';
        }
        if (confirm(msg)==true) {
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'section', value: $(this).data('section')});
            params.push({name: 'newappr', value: newappr});
            var url='/leadordernew/artclay_approve';
            $.post(url, params, function(response){
                if (response.errors=='') {
                    if (newappr == 1) {
                        $(".claymodels_optn_star[data-section='"+section+"']").removeClass('unapproved').addClass('approved').empty().html('<img src="/img/leadorder/star-yellow.svg">');
                    } else {
                        $(".claymodels_optn_star[data-section='"+section+"']").removeClass('approved').addClass('unapproved').empty().html('<img src="/img/leadorder/star.svg">');
                    }
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Approve / Redo Hitorical clay
    $(".clayapprov").unbind('click').click(function (){
        var newappr = 1;
        if ($(this).hasClass("approved")) {
            newappr = 0;
        }
        var clay = $(this).data('clay');
        var msg = 'Approve Clay ?';
        if (newappr == 0) {
            msg = 'Redo Approving Clay ?';
        }
        if (confirm(msg)==true) {
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'claydoc', value: clay});
            params.push({name: 'newappr', value: newappr});
            var url='/leadordernew/artclay_approve';
            $.post(url, params, function(response){
                if (response.errors=='') {
                    if (newappr == 1) {
                        $(".clayapprov[data-clay='"+clay+"']").addClass('approved').empty().html('<img src="/img/leadorder/star-yellow.svg">');
                    } else {
                        $(".clayapprov[data-clay='"+clay+"']").removeClass('approved').empty().html('<img src="/img/leadorder/star.svg">');
                    }
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Remove Historical clay
    $(".claydocremove").unbind('click').click(function (){
        var msg = 'Remove Clay Model '+$(this).data('clayname')+'?';
        if (confirm(msg)==true) {
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'section', value: $(this).data('section')});
            params.push({name: 'claydoc', value: $(this).data('claydoc')});
            var url='/leadordernew/artclay_remove';
            $.post(url, params, function(response){
                if (response.errors=='') {
                    $("#claydocsviewarea").empty().html(response.data.content);
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Preview pics - add
    $(".previewpict_addoptn").unbind('click').click(function (){
        var url="/leadordernew/artdocsupload_prepare";
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'arttype', value: 'previewpics'});
        $.post(url, params, function(response){
            if (response.errors=='') {
                $(".proofdocsupload_container").empty().html(response.data.content);
                $(".proofdocsuploads").show();
                init_previewpics_upload();
                $("input#loctimeout").val(response.data.loctime);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    // Preview pic - remove
    $(".previewpic_remove").unbind('click').click(function (){
        var msg = 'Remove '+$(this).data('previewname')+'?';
        if (confirm(msg)==true) {
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'section', value: $(this).data('section')});
            params.push({name: 'previewdoc', value: $(this).data('previewdoc')});
            var url='/leadordernew/artpreview_remove';
            $.post(url, params, function(response){
                if (response.errors=='') {
                    $("#previewdocsviewarea").empty().html(response.data.content);
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Preview pic - approve
    $(".previewpict_optn_star").unbind('click').click(function (){
        var newappr = 1;
        if ($(this).hasClass("approved")) {
            newappr = 0;
        }
        var msg = 'Approve Option '+$(this).data('section')+'?';
        if (newappr==0) {
            msg = 'Redo Approving Option '+$(this).data('section')+'?';
        }
        if (confirm(msg)==true) {
            var section = $(this).data('section');
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'section', value: section});
            params.push({name: 'newapprove', value: newappr });
            var url='/leadordernew/artpreview_approve';
            $.post(url, params, function(response){
                if (response.errors=='') {
                    if (newappr == 1) {
                        $(".previewpict_optn_star[data-section='"+section+"']").removeClass('unapproved').addClass('approved').empty().html('<img src="/img/leadorder/star-yellow.svg">');
                    } else {
                        $(".previewpict_optn_star[data-section='"+section+"']").removeClass('approved').addClass('unapproved').empty().html('<img src="/img/leadorder/star.svg">');
                    }
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Preview pic historic - remove
    $(".previewremove").unbind('click').click(function (){
        var msg = 'Remove '+$(this).data('previewname')+'?';
        if (confirm(msg)==true) {
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'previewdoc', value: $(this).data('previewdoc')});
            var url='/leadordernew/artpreview_remove';
            $.post(url, params, function(response){
                if (response.errors=='') {
                    $("#previewdocsviewarea").empty().html(response.data.content);
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Preview pic history - approve/redo
    $(".previewpic_approv").unbind('click').click(function (){
        var newappr = 1;
        if ($(this).hasClass("approved")) {
            newappr = 0;
        }
        var msg = 'Approve Preview pic?';
        if (newappr==0) {
            msg = 'Redo Approving Preview pic?';
        }
        if (confirm(msg)==true) {
            var preview = $(this).data('previewpic');
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'preview', value: preview});
            params.push({name: 'newapprove', value: newappr });
            var url='/leadordernew/artpreview_approve';
            $.post(url, params, function(response){
                if (response.errors=='') {
                    if (newappr == 1) {
                        $(".previewpic_approv[data-previewpic='"+preview+"']").addClass('approved').empty().html('<img src="/img/leadorder/star-yellow.svg">');
                    } else {
                        $(".previewpic_approv[data-previewpic='"+preview+"']").removeClass('approved').empty().html('<img src="/img/leadorder/star.svg">');
                    }
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
}

function init_previewpics_upload() {
    $("#proofdocsclosewin").unbind('click').click(function(){
        $(".proofdocsuploads").hide();
    });
    var uploader = new qq.FileUploader({
        element: document.getElementById('artdoc-uploader'),
        action: '/utils/vendorcenterattach',
        uploadButtonText: 'Upload',
        multiple: true,
        debug: false,
        // template: upload_templ,
        // allowedExtensions: ['jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'],
        onComplete: function(id, fileName, responseJSON){
            if (responseJSON.success==true) {
                $(".qq-upload-list").hide();
                var url='/leadordernew/saveproofdocpreload';
                var params=new Array();
                params.push({name: 'ordersession', value: $("input#ordersession").val()});
                params.push({name: 'proofdoc', value: responseJSON.filename});
                params.push({name: 'sourcename', value: fileName});
                params.push({name: 'docsession', value: $("#uploadsessiondod").val()});
                $.post(url, params, function (response) {
                    if (response.errors=='') {
                        $(".proofdocsupload_container").empty().html(response.data.content);
                        update_locperiod(response);
                        init_sortupload();
                    } else {
                        show_error(response);
                    }
                },'json');
            } else {
                alert(responseJSON.error);
                $("div#loader").hide();
                $("div.qq-upload-button").css('visibility','visible');
            }
        }
    });
}
function init_claymodel_upload() {
    $("#proofdocsclosewin").unbind('click').click(function(){
        $(".proofdocsuploads").hide();
    });

    var uploader = new qq.FileUploader({
        element: document.getElementById('artdoc-uploader'),
        action: '/utils/vendorcenterattach',
        uploadButtonText: 'Upload',
        multiple: true,
        debug: false,
        // template: upload_templ,
        // allowedExtensions: ['jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'],
        onComplete: function(id, fileName, responseJSON){
            if (responseJSON.success==true) {
                $(".qq-upload-list").hide();
                var url='/leadordernew/saveproofdocpreload';
                var params=new Array();
                params.push({name: 'ordersession', value: $("input#ordersession").val()});
                params.push({name: 'proofdoc', value: responseJSON.filename});
                params.push({name: 'sourcename', value: fileName});
                params.push({name: 'docsession', value: $("#uploadsessiondod").val()});
                $.post(url, params, function (response) {
                    if (response.errors=='') {
                        $(".proofdocsupload_container").empty().html(response.data.content);
                        update_locperiod(response);
                        init_sortupload();
                    } else {
                        show_error(response);
                    }
                },'json');
            } else {
                alert(responseJSON.error);
                $("div#loader").hide();
                $("div.qq-upload-button").css('visibility','visible');
            }
        }
    });
}

// Change order view by click on prev / next
function order_navigate(order) {
    var params=new Array();
    params.push({name: 'order', value: order});
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    params.push({name: 'brand', value: $("#leadorderbrand").val()});
    params.push({name: 'page', value: $("#currentpage").val()});
    params.push({name: 'edit', value: 0});
    var url="/leadordernew/leadorder_change_new";
    $.post(url, params, function(response) {
        if (response.errors=='') {
            $("#modalLeadOrder").find('div.modal-body').empty().html(response.data.content);
            $("#modalLeadOrder").modal({backdrop: 'static', keyboard: false, show: true});
            // if (parseInt(response.data.cancelorder)===1) {
            //     $("#artModal").find('div.modal-header').addClass('cancelorder');
            // } else {
            //     $("#artModal").find('div.modal-header').removeClass('cancelorder');
            // }
            navigation_init();
        } else {
            show_error(response);
        }
    },'json');
}
// Prepare Send Invoice - change email, add bcc, etc
function prepare_send_invoice() {
    var url="/leadordernew/leadorderinv_prepare";
    var params=new Array();
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    $.post(url,params,function(response){
        if (response.errors=='') {
            $("#sendnotification_body").empty().html(response.data.content);
            $("#sendnotification").show();
            $("div.addbccapprove").click(function(){
                var bcctype=$(this).data('applybcc');
                if (bcctype=='hidden') {
                    $(this).data('applybcc','show').empty().html('hide bcc');
                    $("div#emailbccdata").show();
                    // $("textarea.aprovemail_message").css('height','222');
                } else {
                    $(this).data('applybcc','hidden').empty().html('add bcc');
                    $("div#emailbccdata").hide();
                    // $("textarea.aprovemail_message").css('height','241');
                }
            });
            $("div.approvemail_send").unbind('click').click(function(){
                send_invoicemail()
            });
            $("div.sendnotification_close").unbind('click').click(function(){
                $("#sendnotification_body").empty();
                $("#sendnotification").hide();
            })
        } else {
            show_error(response);
        }
    },'json');
}

// Send Invoice Mail
function send_invoicemail() {
    var order_id=$("div.approvemail_send").data('order');
    var params=new Array();
    params.push({name:'order_id',value:order_id});
    params.push({name:'from',value: $("input#approvemail_from").val()});
    params.push({name:'customer',value:$("input#approvemail_to").val()});
    params.push({name:'subject',value:$("input#approvemail_subj").val()});
    params.push({name:'message', value:$("textarea.aprovemail_message").val()});
    var bcctype=$("div.addbccapprove").data('applybcc');
    var bccmail='';
    if (bcctype=='show') {
        bccmail=$("input#approvemail_copy").val();
    }
    params.push({name:'cc', value:bccmail});
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    var url="/leadordernew/sendinvoice";
    $("#loader").show();
    $.post(url, params, function(response){
        if (response.errors=='') {
            $("#loader").hide();
            $("#sendnotification_body").empty();
            $("#sendnotification").hide();
        } else {
            $("#loader").hide();
            show_error(response);
        }
    }, 'json');
}

function init_copyaddresses(editmode=0) {
    $("div.copyaddress").unbind('click').click(function(){
        var addresstype = $(this).data('addresstype');
        var addresid = $(this).data('address');
        var element = document.querySelector(".fulladdressview[data-addresstype='"+addresstype+"'][data-address='"+addresid+"']");
        copyOrderToClipboard(element);
        if (parseInt(editmode)==1) {
            if (addresstype=='shipping') {
                $(".inpt_addressarea[name='shipname'][data-address='"+addresid+"']").focus();
            } else {
                $(".inpt_addressarea[name='customer_name'][data-address='"+addresid+"']").focus();
            }
        }
    });
    $("div.copyemail").unbind('click').click(function(){
        var contactid = $(this).data('contact');
        var element = document.querySelector("input.contactdata[data-contact='"+contactid+"'][data-fld='contact_emal']");
        copyOrderInputToClipboard(element);
    });
    $("div.copytrackcode").unbind('click').click(function(){
        var tracking = $(this).data('track');
        var item = $(this).data('item');
        var color = $(this).data('color');
        var element = document.querySelector("input.fulflmship_inpttrack[data-item='"+item+"'][data-color='"+color+"'][data-track='"+tracking+"'][data-fld='trackcode']");
        copyOrderInputToClipboard(element);
    })
}

function init_fulfillment_history() {
    if ($(".btbox").length > 0) {
        $(".btbox_arrow").unbind('click').click(function(){
            var order = $(this).data('btbox');
            if ($(this).parent().hasClass('btbox_open')) {
                $(".btbox").removeClass('btbox_open');
                $(".btbox_arrow").empty().html('<i class="fa fa-caret-right" aria-hidden="true"></i>');
                $(".btbox_body").removeClass('btbox_open');
                $(".btshipact").removeClass('btbox_open');
            } else {
                $(".btbox").removeClass('btbox_open');
                $(".btbox_arrow").empty().html('<i class="fa fa-caret-right" aria-hidden="true"></i>');
                $(".btbox_body").removeClass('btbox_open');
                $(".btshipact").removeClass('btbox_open');
                $(".btbox[data-btbox='"+order+"']").addClass('btbox_open');
                $(".btbox_arrow[data-btbox='"+order+"']").empty().html('<i class="fa fa-caret-down" aria-hidden="true"></i>');
                $(".btbox_body[data-btbox='"+order+"']").addClass('btbox_open');
                $(".shipaddrs_tab").removeClass('active');
                $(".shipaddrs_body").removeClass('active');
                $(".btbox_body[data-btbox='"+order+"']").find('div.shipaddrs_tab:first').addClass('active');
                $(".btbox_body[data-btbox='"+order+"']").find('div.shipaddrs_body:first').addClass('active');
                $(".btshipact[data-btbox='"+order+"']").addClass('btbox_open');
            }
        });
        $(".shipaddrs_tab").unbind('click').click(function(){
            if ($(this).hasClass('active')) {
            } else {
                var method = $(this).data('method');
                $(".shipaddrs_tab").removeClass('active');
                $(".shipaddrs_body").removeClass('active');
                $(".shipaddrs_body[data-method='"+method+"']").addClass('active');
                $(".shipaddrs_tab[data-method='"+method+"']").addClass('active');
            }
        });
        $(".btbox_icon").unbind('click').click(function(){
            var docurl = $(this).data('url');
            var docname = $(this).data('file');
            var newWin = window.open(docurl,docname,"width=800,height=580,top=120,left=320,resizable=yes,scrollbars=yes,status=yes");
        });
    }
}

function init_artdata_show() {
    // Link in Update History View
    $(".historydetailsview").unbind('click').click(function(){
        var history = $(this).data('history');
        var params=new Array();
        params.push({name: 'artwork_history_id', value: history});
        var url="/leadordernew/show_update_details";
        $.post(url, params, function(response){
            if (response.errors=='') {
                $(".historydataview").empty().html(response.data.content).show();
                $(".closehistory").unbind('click').click(function (){
                    $(".historydataview").empty().hide();
                });
            } else {
                show_error(response);
            }
        },'json');
    });
    // Proofs docs source
    $(".uploadproofs").unbind('click').click(function(){
        var profdoc = $(this).data('proofdoc');
        var params=new Array();
        params.push({name: 'proofdoc', value : profdoc});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url = "/leadordernew/showproofdoc";
        $.post(url, params, function (response) {
            if (response.errors == '') {
                openai(response.data.proofdocurl, response.data.proofdocname);
            } else {
                show_error(response);
            }
        }, 'json');
    })
    // Art location - source
    $("div.artbox_filenameorg").unbind('click').click(function(){
        var params=new Array();
        params.push({name: 'artloc', value: $(this).data('artloc')});
        params.push({name: 'doctype', value: 'source'});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url='/leadordernew/artlocation_view';
        $.post(url, params, function(response){
            if (response.errors == '') {
                if (response.data.arttype=='logo') {
                    openai(response.data.artlocurl, 'Source');
                } else {
                    var a=response.data.viewurls;
                    var numpp=1;
                    var label='';
                    a.forEach(function(entry) {
                        label='AI '+numpp;
                        openai(entry, label);
                        numpp++;
                    });
                }
            } else {
                show_error(response);
            }
        }, 'json');
    });
    // Art location - Result file
    $(".artbox_filenamevect.readyfile").unbind('click').click(function(){
        var params=new Array();
        params.push({name: 'artloc', value: $(this).data('artloc')});
        params.push({name: 'doctype', value: 'redrawn'});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url='/leadordernew/artlocation_view';
        $.post(url, params, function(response){
            if (response.errors == '') {
                if (response.data.arttype=='logo') {
                    openai(response.data.artlocurl, 'AI Redrawn');
                } else {
                    var a=response.data.viewurls;
                    var numpp=1;
                    var label='';
                    a.forEach(function(entry) {
                        label='AI Redrawn '+numpp;
                        openai(entry, label);
                        numpp++;
                    });
                }
            } else {
                show_error(response);
            }
        },'json');
    });
    // Templates
    // Master
    $(".templatebox_icon").unbind('click').click(function(){
        if ($(this).hasClass('master')) {
            var docurl = $(this).data('url');
            var doclabel = $(this).data('label');
            openai(docurl, doclabel);
        } else {
            var params={'ordersession': $("input#ordersession").val()}
            var url="/leadordernew/art_showtemplates";
            $.post(url, params, function(response){
                if (response.errors=='') {
                    if (parseInt(response.data.custom)==1) {
                        $("#artNextModal").find('div.modal-dialog').css('width','665px');
                        $("#artNextModal").find('.modal-title').empty().html('Item Template');
                        $("#artNextModal").find('div.modal-body').empty().html(response.data.content);
                        $("#artNextModal").modal({backdrop: 'static', keyboard: false, show: true});
                        $("#artNextModal").on('hidden.bs.modal', function (e) {
                            $(document.body).addClass('modal-open');
                        })
                    } else {
                        for (index = 0; index < response.data.templates.length; ++index) {
                            openai(response.data.templates[index]['fileurl'], response.data.templates[index]['filename']);
                        }
                    }
                } else {
                    show_error(response);
                }
            }, 'json');
        }
    });
    // Print details
    $(".orderitemimprint").unbind('click').click(function(){
        var orderitem_id = $(this).data('orderitem');
        var params = Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'orderitem_id', value: orderitem_id});
        params.push({name: 'edit', value: 0});
        var url = "/leadordernew/neworderitemimprints";
        $.post(url, params, function (response){
            if (response.errors=='') {
                // Print details
                $(".imprintdetails_popup").empty().html(response.data.imprintview).show();
                init_imprint_details();
            } else {
                show_error(response);
            }
        },'json');
    });
    $(".button_newart_text").unbind('click').click(function (){
        var loctype=$("select#arttypechoice").val();
        if (loctype=='Repeat') {
            $("#archiveord").val('');
            $(".artrepeatdataarea").show();
            $("div.orderarchive_save").unbind('click').click(function(){
                var order_num=$("input#archiveord").val();
                if (order_num!='') {
                    save_newartloccopy(order_num);
                } else {
                    alert('Enter Order Number');
                }
            });
            $("#artcloserepeat").unbind('click').click(function(){
                $(".artrepeatdataarea").hide();
                init_onlineleadorder_edit();
            })
        } else {
            var params=new Array();
            params.push({name :'loctype', value : loctype});
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            var url="/leadordernew/artlocation_add";
            $.post(url, params, function(response) {
                if (response.errors=='') {
                    if (loctype=='Logo' || loctype=='Reference') {
                        $(".artlogoupload_container").empty().html(response.data.content);
                        $(".artlogouploadarea").show();
                        init_artimagelogoupload(loctype);
                        // $("div.artlogouploadsave_data").unbind('click').click(function(){
                        //     save_newleadlogoartloc(loctype);
                        // });
                        $("#artcloseupload").unbind('click').click(function (){
                            $(".artlogoupload_container").empty();
                            $(".artlogouploadarea").hide();
                        });
                    } else if(loctype=='Text') {
                        $("div#artlocationsarea").empty().html(response.data.content);
                    }
                    update_locperiod(response);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Custom text
    $(".artbox_iconfile.customtext").unbind('click').click(function(){
        var artloc = $(this).data('artloc');
        var params = new Array();
        params.push({name: 'artloc', value: artloc});
        params.push({name: 'fldname', value: 'customer_text'})
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url='/leadordernew/artlocation_customtextview';
        $.post(url, params, function(response) {
            if (response.errors=='') {
                $(".artmessages_container").empty().html(response.data.content);
                $(".artmessagesdataarea").show();
                $("div.prpopuptext-save").show();
                $("textarea.artworkusertext").focus();
                $("div.artmessage-bluebtn").unbind('click').click(function(){
                    save_leadordercustomtext(artloc, 'customer_text');
                });
                $("#artclosemessages").unbind('click').click(function(){
                    $(".artmessagesdataarea").hide();
                })
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    // Rush option
    $("input.artlockdata").unbind('change').change(function(){
        var artloc = $(this).data('artloc');
        var newval = 0;
        if ($(this).prop('checked')==true) {
            newval = 1;
        }
        var params = new Array();
        params.push({name: 'artloc', value: artloc});
        params.push({name: 'fldname', value: 'rush'})
        params.push({name: 'newval', value: newval});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url = 'leadordernew/artlocation_change_parametr';
        $("#loader").show();
        $.post(url, params, function(response) {
            if (response.errors=='') {
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json')
    });
    // Redo
    $("input.artredrawlock").unbind('change').change(function(){
        var artloc = $(this).data('artloc');
        var newval = 0;
        if ($(this).prop('checked')==true) {
            newval = 1;
        }
        var params = new Array();
        params.push({name: 'artloc', value: artloc});
        params.push({name: 'fldname', value: 'redo'})
        params.push({name: 'newval', value: newval});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url = 'leadordernew/artlocation_change_parametr';
        $("#loader").show();
        $.post(url, params, function(response) {
            if (response.errors=='') {
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    // Redo Message
    $(".artbox_iconfile.active").unbind('click').click(function(){
        var artloc = $(this).data('artloc');
        var params = new Array();
        params.push({name: 'artloc', value: artloc});
        params.push({name: 'fldname', value: 'redraw_message'});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url='/leadordernew/artlocation_customtextview';
        $.post(url, params, function(response) {
            if (response.errors=='') {
                $(".artmessages_container").empty().html(response.data.content);
                $(".artmessagesdataarea").show();
                $("div.prpopuptext-save").show();
                $("textarea.artworkusertext").focus();
                $("div.artmessage-bluebtn").unbind('click').click(function(){
                    save_leadordercustomtext(artloc, 'redraw_message');
                });
                $("#artclosemessages").unbind('click').click(function(){
                    $(".artmessagesdataarea").hide();
                })
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    $(".artrepeattxtlabel").unbind('change').change(function(){
        var artloc = $(this).data('artloc');
        var params = new Array();
        params.push({name: 'artloc', value: artloc});
        params.push({name: 'fldname', value: 'repeat_text'})
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url = 'leadordernew/artlocation_change_parametr';
        $("#loader").show();
        $.post(url, params, function(response) {
            if (response.errors=='') {
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    $(".artboxfontinpt.active").unbind('click').click(function(){
        change_leadartlockfont($(this).data('artloc'));
    });
    // Remove location
    $(".artbox_remove").unbind('click').click(function(){
        var arttype = $(this).data('arttype');
        var msg = 'Remove Location '+arttype+'?';
        if (confirm(msg)==true) {
            var url="/leadordernew/artlocation_remove";
            var params=new Array();
            params.push({name: 'artloc', value: $(this).data('artloc')});
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            $.post(url,params, function(response){
                if (response.errors=='') {
                    $("div#artlocationsarea").empty().html(response.data.content);
                    $("input#loctimeout").val(response.data.loctime);
                    update_locperiod(response);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Proof docs add
    $(".artproofs_addoptn").unbind('click').click(function (){
        var url="/leadordernew/artdocsupload_prepare";
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'arttype', value: 'proofdocs'});
        $.post(url, params, function(response){
            if (response.errors=='') {
                $(".proofdocsupload_container").empty().html(response.data.content);
                $(".proofdocsuploads").show();
                init_proofdocs_upload();
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    // Proof docs remove
    $(".artproofs_remove").unbind('click').click(function (){
        var msg = 'Remove Proof '+$(this).data('proofname')+'?';
        if (confirm(msg)==true) {
            var url="/leadordernew/removeprofdoc";
            var params=new Array();
            params.push({name: 'artproof', value: $(this).data('proofdoc')});
            params.push({name: 'section', value: $(this).data('section')});
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            $.post(url, params, function (response) {
                if (response.errors=='') {
                    $(".artproofs_body").empty().html(response.data.content);
                    update_locperiod(response);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Approve / Redo
    $(".optn_star").unbind('click').click(function(){
        var section = $(this).data('section');
        var newapprov = 1;
        var msg = 'Approve Opt '+section+'?';
        if ($(".artproofs_optn[data-section='"+section+"']").hasClass('approved')) {
            newapprov = 0;
            msg = 'Redo Approving Opt '+section+'?';
        }
        if (confirm(msg)==true) {
            var url="/leadordernew/profdocapprove";
            var params=new Array();
            params.push({name: 'section', value: $(this).data('section')});
            params.push({name: 'newapprov', value: newapprov});
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            $.post(url, params, function (response) {
                if (response.errors=='') {
                    $(".artproofheader_apprvl").removeClass('approval').removeClass('notapproval').addClass(response.data.headclass);
                    $(".artproofheader_apprvl").empty().html(response.data.content);
                    if (parseInt(response.data.approved)==1) {
                        $(".artproofs_optn[data-section='"+response.data.section+"']").addClass('approved');
                    } else {
                        $(".artproofs_optn[data-section='"+response.data.section+"']").removeClass('approved');
                    }
                    $(".proofdocoption[type='checkbox']:checked").prop('checked',false)
                    update_locperiod(response);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Open Proof docs
    $(".artproofheader_open").unbind('click').click(function (){
        var cnt = $(".proofdocoption[type='checkbox']:checked").length;
        if (parseInt(cnt) > 0) {
            var options = '';
            $(".proofdocoption[type='checkbox']:checked").each(function () {
                options+=$(this).data('proofopt')+'|';
            });
            var url="/leadordernew/profdocsopen";
            var params=new Array();
            params.push({name: 'sections', value: options});
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            $.post(url, params, function (response) {
                if (response.errors=='') {
                    var a = response.data.docs;
                    var label='';
                    var link = '';
                    a.forEach(function(entry) {
                        label = entry['label'];
                        link = entry['link'];
                        openai(link, label);
                    });
                    $(".proofdocoption[type='checkbox']:checked").prop('checked',false)
                    update_locperiod(response);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Send Email
    $(".artproofheader_send.active").unbind('click').click(function (){
        var cnt = 0;
        var historical = 0;
        if ($(this).hasClass('proofhistory')) {
            cnt = $(".proofdoccheck[type='checkbox']:checked").length;
            historical = 1;
        } else {
            cnt = $(".proofdocoption[type='checkbox']:checked").length;
        }
        if (parseInt(cnt) > 0) {
            var url="/leadordernew/prepare_profdocemail";
            var params=new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            $.post(url,params,function(response) {
                if (response.errors=='') {
                    $("#sendnotification_body").empty().html(response.data.content);
                    $(".sendnotification").show();
                    $(".sendnotification_close").unbind('click').click(function (){
                        $(".sendnotification").hide();
                        update_locperiod(response);
                        init_onlineleadorder_edit();
                    });
                    $("div.approvemail_send").click(function(){
                        send_leadapprovemail(historical);
                    });
                    update_locperiod(response);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // Proof docs - history view
    // Approve
    $(".proof_approve").unbind('click').click(function (){
        var proofdoc = $(this).data('proofdoc');
        var newapprov = 1;
        var msg = 'Approve Proof Doc?'
        if ($(this).hasClass('approved')) {
            newapprov = 0;
            msg = 'Redo Approve Proof Doc?';
        }
        if (confirm(msg)==true) {
            var url="/leadordernew/profdocapprove";
            var params=new Array();
            params.push({name: 'proofdoc', value: proofdoc});
            params.push({name: 'newapprov', value: newapprov});
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            $.post(url, params, function (response) {
                if (response.errors=='') {
                    $(".artproofheader_apprvl").removeClass('approval').removeClass('notapproval').addClass(response.data.headclass);
                    $(".artproofheader_apprvl").empty().html(response.data.content);
                    if (newapprov==1) {
                        $(".proof_approve[data-proofdoc='"+proofdoc+"']").addClass('approved');
                        $(".proof_approve[data-proofdoc='"+proofdoc+"']").empty().html('<img src="/img/leadorder/star-yellow.svg" alt="Star yellow"/>');
                    } else {
                        $(".proof_approve[data-proofdoc='"+proofdoc+"']").removeClass('approved');
                        $(".proof_approve[data-proofdoc='"+proofdoc+"']").empty().html('<img src="/img/leadorder/star.svg" alt="Star"/>');
                    }
                    update_locperiod(response);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });

}

function change_leadartlockfont(art_id) {
    var url="/leadordernew/artlocation_fontselect";
    var params=new Array();
    params.push({name: 'art_id', value :art_id});
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    $.post(url, params, function(response){
        if (response.errors=='') {
            $("#artNextModal").find('div.modal-dialog').css('width','533');
            $("#artNextModal").find('.modal-title').empty().html('Select Font');
            $("#artNextModal").find('div.modal-body').empty().html(response.data.content);
            $("#artNextModal").modal({backdrop: 'static', keyboard: false, show: true});
            $("#artNextModal").on('hidden.bs.modal', function (e) {
                $(document.body).addClass('modal-open');
            })
            new SimpleBar(document.getElementById('prpopup-fontsarea'), { autoHide: false });
            // $("div.imprintfonts").jqTransform();
            $("div#popupwin input.fontmanual").change(function(){
                var fontval=$(this).val();
                $("input#fontselectfor").val(fontval);
                $("div.font_button_select").addClass('active');
            })
            $("input.fontoption").click(function(){
                var fontval=$(this).val();
                $("input#fontselectfor").val(fontval);
                $("div.font_button_select").addClass('active');
            })
            /* Init Management */
            $("div.prpopupcolors-btn").click(function(){
                var fontval=$("input#fontselectfor").val();
                $("input.artfont[data-artworkartid="+art_id+"]").val(fontval);
                $("#artNextModal").modal('hide');
                change_leadartlocation('font', fontval, art_id);
                $("input.art_input[data-artloc='"+art_id+"']").val(fontval);
            })
            // active
            update_locperiod(response);
            init_onlineleadorder_edit();
        } else {
            show_error(response);
        }
    }, 'json')
}

function change_leadartlocation(field, newval, art_id) {
    var params = new Array();
    params.push({name: 'artloc', value: art_id});
    params.push({name: 'fldname', value: field})
    params.push({name: 'newval', value: newval});
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    var url = 'leadordernew/artlocation_change_parametr';
    $("#loader").show();
    $.post(url, params, function(response) {
        if (response.errors=='') {
            $("#loader").hide();
                        update_locperiod(response);
            init_onlineleadorder_edit();
        } else {
            $("#loader").hide();
            show_error(response);
        }
    },'json');
}

function send_leadapprovemail(historical) {
    var artwork=$("input#artwork_id").val();
    var options = '';
    if (historical==0) {
        $(".proofdocoption[type='checkbox']:checked").each(function () {
            options+=$(this).data('proofopt')+'|';
        });
    }
    var proofdocs = '';
    if (historical==1) {
        $(".proofdoccheck[type='checkbox']:checked").each(function () {
            proofdocs+=$(this).data('proofdoc')+'|';
        })
    }
    var params=new Array();
    params.push({name:'artwork_id',value: artwork});
    params.push({name:'from',value: $("input#approvemail_from").val()});
    params.push({name:'customer',value:$("input#approvemail_to").val()});
    params.push({name:'subject',value:$("input#approvemail_subj").val()});
    params.push({name:'message', value:$("textarea.aprovemail_message").val()});
    var bcctype=$("div.addbccapprove").data('applybcc');
    var bccmail='';
    if (bcctype=='show') {
        bccmail=$("input#approvemail_copy").val();
    }
    params.push({name:'cc', value:bccmail});
    params.push({name: 'sections', value: options});
    params.push({name: 'proofdocs', value: proofdocs});
    params.push({name: 'historical', value: historical});
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    var url="/leadordernew/sendproofs";
    $.post(url, params, function(response){
        if (response.errors=='') {
            $(".sendnotification").hide();
            $(".artproofs_body").empty().html(response.data.content);
            $(".proofdocoption[type='checkbox']:checked").prop('checked',false)
            update_locperiod(response);
            init_onlineleadorder_edit();
        } else {
            show_error(response);
        }
    }, 'json');
}

function init_proofdocs_upload() {
    $("#proofdocsclosewin").unbind('click').click(function(){
        $(".proofdocsuploads").hide();
    });

    var uploader = new qq.FileUploader({
        element: document.getElementById('artdoc-uploader'),
        action: '/artproofrequest/proofattach',
        uploadButtonText: 'Upload',
        multiple: true,
        debug: false,
        // template: upload_templ,
        params: {
            'artwork_id': $("#artdoc-uploader").data("artwork")
        },
        allowedExtensions: ['pdf','PDF'],
        onComplete: function(id, fileName, responseJSON){
            if (responseJSON.success==true) {
                $(".qq-upload-list").hide();
                var url='/leadordernew/saveproofdocpreload';
                var params=new Array();
                params.push({name: 'ordersession', value: $("input#ordersession").val()});
                params.push({name: 'proofdoc', value: responseJSON.filename});
                params.push({name: 'sourcename', value: responseJSON.srcname});
                params.push({name: 'docsession', value: $("#uploadsessiondod").val()});
                $.post(url, params, function (response) {
                    if (response.errors=='') {
                        $(".proofdocsupload_container").empty().html(response.data.content);
                        update_locperiod(response);
                        init_sortupload();
                    } else {
                        show_error(response);
                    }
                },'json');
            } else {
                alert(responseJSON.error);
                $("div#loader").hide();
                $("div.qq-upload-button").css('visibility','visible');
            }
        }
    });
}

function init_sortupload() {
    $("select.uploaddocsection").unbind('change').change(function() {
        var params = new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'docsession', value: $("#uploadsessiondod").val()});
        params.push({name: 'doc_id', value: $(this).data('artdoc')});
        params.push({name: 'doc_option', value: $(this).val()});
        var url = '/leadordernew/sortdocupload';
        $.post(url, params, function (response) {
            if (response.errors=='') {
                update_locperiod(response);
            } else {
                show_error(response);
            }
        },'json');
    });
    $(".preloaddocsave").unbind('click').click(function(){
        var params = new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'docsession', value: $("#uploadsessiondod").val()});
        var url='/leadordernew/saveartdocpreload';
        $.post(url, params, function (response) {
            if (response.errors=='') {
                $(".proofdocsuploads").hide();
                if (response.data.arttype=='proofdocs') {
                    $(".artproofs_body").empty().html(response.data.content);
                } else if (response.data.arttype=='claymodels') {
                    $("#claydocsviewarea").empty().html(response.data.content);
                } else {
                    $("#previewdocsviewarea").empty().html(response.data.content);
                }
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
}

function save_leadordercustomtext(artloc, fldname) {
    var params=new Array();
    params.push({name: 'artloc', value: artloc});
    params.push({name: 'message', value: $("textarea.artworkusertext").val()});
    params.push({name: 'fldname', value: fldname});
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    var url='/leadordernew/artlocation_rdnotesave';
    $.post(url, params, function(response){
        if (response.errors=='') {
            $(".artmessagesdataarea").hide();
            $("div#artlocationsarea").empty().html(response.data.content);
            update_locperiod(response);
            init_onlineleadorder_edit();
        } else {
            show_error(response);
        }
    }, 'json');
}

function save_newartloccopy(order_num) {
    var params=new Array();
    // params.push({name: 'artwork_id', value: artwork_id});
    params.push({name: 'order_num', value: order_num});
    params.push({name: 'loctype', value: 'Repeat'});
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    var url="/leadordernew/artnewlocation_save";
    $.post(url, params, function(response){
        if (response.errors=='') {
            $(".artrepeatdataarea").hide();
            $("div#artlocationsarea").empty().html(response.data.content);
            update_locperiod(response);
            init_onlineleadorder_edit();
        } else {
            show_error(response);
        }
    }, 'json');
}

function init_artimagelogoupload(loctype) {
    var uploader = new qq.FileUploader({
        element: document.getElementById('file-uploader'),
        allowedExtensions: ['jpg','gif', 'jpeg', 'pdf', 'ai', 'eps','doc', 'docx', 'png'],
        action: '/artproofrequest/art_redrawattach',
        multiple: true,
        debug: false,
        uploadButtonText: 'Upload',
        onComplete: function(id, fileName, responseJSON){
            if (responseJSON.success) {
                var params=new Array();
                params.push({name: 'logo', value: responseJSON.uplsource});
                params.push({name: 'logosource', value: fileName})
                params.push({name: 'loctype', value: loctype});
                params.push({name: 'ordersession', value: $("input#ordersession").val()});
                var url="/leadordernew/artnewlocation_save";
                $.post(url, params, function(response){
                    if (response.errors=='') {
                        $(".artlogoupload_container").empty();
                        $(".artlogouploadarea").hide();
                        $("div#artlocationsarea").empty().html(response.data.content);
                        update_locperiod(response);
                        init_onlineleadorder_edit();
                    } else {
                        show_error(response);
                    }
                }, 'json');
            }
        }
    });
}

function init_payment_links() {
    $(".balancedue_linkicon").unbind('click').click(function (){
        var element = document.querySelector("#checkoutlink");
        copyOrderToClipboard(element);
        $(element).hide();
        var url = $("#checkoutlink").val();
        var newWindow = window.open(url, 'paymentview');
    });
    $(".balancedue_send").unbind('click').click(function (){
        var url="/leadordernew/prepare_checkout_invite";
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        $.post(url, params, function(response){
            if (response.errors=='') {
                $(".sendcheckoutnotificationcontent").empty().html(response.data.content);
                $(".sendcheckoutnotificationarea").show();
                $(".sendcheckoutnotificationclosewin").unbind('click').click(function(){
                    $(".sendcheckoutnotificationarea").hide();
                });
                $(".invitecheckout_send").unbind('click').click(function (){
                    send_checkout_invite();
                })
            } else {
                show_error(response);
            }
        },'json');
    });
    // Unlock Payment
    $(".paymentcard_lock").unbind('click').click(function (){
        var paymentid = $(this).data('payid');
        var url = '/welcome/unlockcontent';
        $.post(url, [], function(response){
            if (response.errors=='') {
                $("#unlockContentModal").find('div.modal-body').empty().html(response.data.content);
                $("#unlockContentModal").modal({backdrop: 'static', keyboard: false, show: true});
                $("#unlockContentModal").on('hidden.bs.modal', function (e) {
                    $(document.body).addClass('modal-open');
                });
                $('#unlockContentModal').on('shown.bs.modal', function () {
                    $('#contentunlock').focus();
                })
                $("#unlockContentModal").find('input.unlockcode').focus();
                init_unlockcontent(paymentid);
            } else {
                show_error(response);
            }
        },'json');
    });
    // Charge order
    $(".paymentcard_charge").unbind('click').click(function (){
        // var paymentid = $(this).data('charge');
        var params=new Array();
        params.push({name: 'order_payment_id', value: $(this).data('charge')});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'callpage', value: $("input#currentpage")});
        params.push({name: 'brand', value: $("input#leadorderbrand")});
        var url="/leadordernew/leadorder_paycharge";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                $("#modalLeadOrder").find('div.modal-body').empty().html(response.data.content);
                // $("#modalLeadOrder").modal({backdrop: 'static', keyboard: false, show: true});
                clearTimeout(timerId);
                $("#loader").hide();
                init_onlineleadorder_edit();
            } else {
                $("#loader").hide();
                show_error(response);
                // $(".chargeinput[data-charge='"+charge_id+"'][data-field='cardnum']").val('');
                // $(".chargeinput[data-charge='"+charge_id+"'][data-field='cardcode']").val('');
            }
        },'json');

    })
    $(".paymnt_viewdeclined").unbind('click').click(function (){
        var params=new Array();
        params.push({name: 'order_id', value: $(this).data('order')});
        var url='/leadordernew/show_charge_attempts';
        $.post(url, params, function(response){
            if (response.errors=='') {
                $(".paymentattempts_container").empty().html(response.data.content);
                $(".paymentsattemptsview").show();
                new SimpleBar(document.getElementById('paymentattempts_table_body'), {autoHide: false});
                $("#paymentattemptsclosewin").unbind('click').click(function (){
                    $(".paymentsattemptsview").hide();
                })
            } else {
                show_error(response);
            }
        },'json');
    });
    $(".btn_addcard").unbind('click').click(function(){
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/add_leadorder_charge";
        $.post(url,params, function(response){
            $(".paymentbox").empty().html(response.data.content);
            $(".paymentcard_charge[data-charge='"+response.data.charge+"']").show();
            update_locperiod(response);
            init_onlineleadorder_edit();
        },'json');
    });
    $(".chargeinput").unbind('change').change(function (){
        var params=new Array();
        var fldname=$(this).data('fld');
        var chargeid=$(this).data('charge');
        params.push({name:'charge', value: chargeid});
        params.push({name:'fldname', value: fldname});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_leadorder_charges";
        $.post(url, params, function (response){
            if (response.errors=='') {
                if (fldname=='cardnum') {
                    $("input.paymentcard_number[data-charge='"+chargeid+"']").val(response.data.cardnum);
                }
                if (parseInt(response.data.hidelock)==1) {
                    $(".paymentcard_lock[data-payid='"+chargeid+"']").hide();
                    // $(".pay_method_buttonsend[data-charge='"+chargeid+"']").show();
                }
                $("input#loctimeout").val(response.data.loctime);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
                if (typeof response.data.oldval !== 'undefined') {
                    $("input.chargeinput[data-charge='"+response.mdata.charge+"'][data-fld='"+response.data.fldname+"']").val(response.data.oldval);
                }
            }
        },'json');
    });
    $(".orddtls_addmanual").unbind('click').click(function (){
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/paymentadd";
        $.post(url, params, function(response){
            if (response.errors=='') {
                $(".paymentmanual_container").empty().html(response.data.content);
                $(".paymentmanualarea").show();
                $("#paymentmanualclosewin").unbind('click').click(function (){
                    $(".paymentmanualarea").hide();
                })
                $("input.paydatadetails.paydate").datepicker({
                    autoclose: true,
                    todayHighlight: true
                });
                $("div.paymentdatasave").unbind('click').click(function(){
                    var params=$("form#paymentdataform").serializeArray();
                    params.push({name: 'ordersession', value: $("input#ordersession").val()});
                    var url="/leadordernew/payment_save";
                    $.post(url, params, function(response){
                        if (response.errors=='') {
                            $(".paymentmanualarea").hide();
                            $("#paymhist_tbl_body").empty().html(response.data.content);
                            $(".totalpaymnt_price").empty().html(response.data.payment_total);// payment_total
                            // $(".totalduedataviewarea").empty().html(response.data.total_due);
                            // if (response.data.ordersystem=='new') {
                            //     openbalancemanage(response.data.balanceopen);
                            // }
                            $("input#loctimeout").val(response.data.loctime);
                            init_onlineleadorder_edit();
                        } else {
                            show_error(response);
                        }
                    },'json');
                })
                $("input.paydatadetails").unbind('change').change(function(response){
                    var params=new Array();
                    params.push({name: 'fldname', value: $(this).data('fldname')});
                    params.push({name: 'newval', value: $(this).val()});
                    params.push({name: 'ordersession', value: $("input#ordersession").val()});
                    var url="/leadordernew/payment_edit";
                    $.post(url, params, function(response){
                        if (response.errors=='') {
                            $("input#loctimeout").val(response.data.loctime);
                            init_onlineleadorder_edit();
                        } else {
                            show_error(response);
                        }
                    },'json');
                });
                $("select.paydatadetails").unbind('change').change(function(response){
                    var params=new Array();
                    params.push({name: 'fldname', value: 'paytype'});
                    params.push({name: 'newval', value: $(this).val()});
                    params.push({name: 'ordersession', value: $("input#ordersession").val()});
                    var url="/leadordernew/payment_edit";
                    $.post(url, params, function(response){
                        if (response.errors=='') {
                            $("input#loctimeout").val(response.data.loctime);
                            init_onlineleadorder_edit();
                        } else {
                            show_error(response);
                        }
                    },'json');
                });
                $("input#loctimeout").val(response.data.loctime);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    // Balance management
    $(".balancemanage_radio").unbind('change').change(function (){
        var params=new Array();
        params.push({name: 'entity', value:'order'});
        params.push({name: 'fldname', value: 'balance_manage'});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_order_commondata";
        $.post(url, params, function(response){
            if (response.errors=='') {
                $("div.balancemanageapp").empty().html(response.data.appcontent);
                if ($("input.creditappduedate").length==1) {
                    $("input.creditappduedate").datepicker({
                        autoclose: true
                    });
                }
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    $("select.creditappselectterm").unbind('change').change(function(){
        var params=new Array();
        params.push({name: 'entity', value:'order'});
        params.push({name: 'fldname', value: 'balance_term'});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_order_commondata";
        $.post(url, params, function(response){
            if (response.errors=='') {
                $("input#loctimeout").val(response.data.loctime);
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    $("input.creditappduedate").unbind('change').change(function(){
        var params=new Array();
        params.push({name: 'entity', value:'order'});
        params.push({name: 'fldname', value: 'credit_appdue'});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadorder/change_order_commondata";
        $.post(url, params, function(response){
            if (response.errors=='') {
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });

}

function init_unlockcontent(paymentid) {
    $("input#contentunlock").keypress(function(event) {
        if (event.which == 13) {
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'code', value: $("input#contentunlock").val()});
            params.push({name: 'order_payment_id', value: paymentid});
            var url = '/leadordernew/unlockpayparams';
            $.post(url, params, function (resposne) {
                if (resposne.errors=='') {
                    $("input.paymentcard_number[data-charge='"+paymentid+"']").val(resposne.data.cardnum);
                    $("input.paymentcard_cvc[data-charge='"+paymentid+"']").val(resposne.data.cardcode);
                    $("#unlockContentModal").modal('hide');
                    $(".paymentcard_lock[data-payid='"+paymentid+"']").hide();
                    $(".paymentcard_charge[data-charge='"+paymentid+"']").show();
                    // $(".pay_method_buttonsend[data-charge='"+paymentid+"']").show();
                    // $(".pay_method_button[data-charge='"+paymentid+"']").find('input.autopaycharge').prop('checked',true);
                    // $(".pay_method_button[data-charge='"+paymentid+"']").show();
                } else {
                    show_error(resposne);
                }
            },'json');
        }
    });
    $(".unlockpaymentbtn").unbind('click').click(function () {
        var params = new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'code', value: $("input#contentunlock").val()});
        params.push({name: 'order_payment_id', value: paymentid});
        var url = '/leadordernew/unlockpayparams';
        $.post(url, params, function (resposne) {
            if (resposne.errors=='') {
                $("input.paymentcard_number[data-charge='"+paymentid+"']").val(resposne.data.cardnum);
                $("input.paymentcard_cvc[data-charge='"+paymentid+"']").val(resposne.data.cardcode);
                $("#unlockContentModal").modal('hide');
                $(".paymentcard_lock[data-payid='"+paymentid+"']").hide();
                // $(".pay_method_buttonsend[data-charge='"+paymentid+"']").show();
                // $(".pay_method_button[data-charge='"+paymentid+"']").find('input.autopaycharge').prop('checked',true);
                // $(".pay_method_button[data-charge='"+paymentid+"']").show();
            } else {
                show_error(resposne);
            }
        },'json');
    });
}

function send_checkout_invite() {
    var url="/leadordernew/send_checkout_invite";
    var params=new Array();
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    params.push({name: 'invite_name', value: $("#invitecheckoutname_to").val()});
    params.push({name: 'invite_email', value: $("#invitecheckoutemail_to").val()});
    if ($("#invitecheckoutemail_cc").length > 0) {
        // params.push({name: 'cc_name', value: $("#invitecheckoutname_cc").val()});
        params.push({name: 'cc_email', value: $("#invitecheckoutemail_cc").val()});
    }
    if ($("#invitecheckoutemail_bcc").length > 0) {
        // params.push({name: 'bcc_name', value: $("#invitecheckoutname_bcc").val()});
        params.push({name: 'bcc_email', value: $("#invitecheckoutemail_bcc").val()});
    }
    params.push({name: 'subject', value: $("#invitecheckoutsubject").val()})
    $.post(url, params, function (response){
        if (response.errors=='') {
            $(".sendcheckoutnotificationarea").hide();
            $(".orddtls_historybox").empty().html(response.data.histoyview);
            init_leadorderparts_scrolls();
            init_artdata_show();
        } else {
            show_error(response);
        }
    },'json');
}

// Init Lead Order Edit
function init_onlineleadorder_edit() {
    // Close button
    init_closebutton();
    init_leadorderparts_scrolls();
    init_claypreview_tabs();
    init_copyaddresses(1);
    init_fulfillment_history();
    init_artdata_show();
    // Edit
    init_orderdata_change();
    init_contacts_change();
    init_addneworderitem();
    init_orderitem_manage();
    init_shipbill_manage();
    init_payment_links();
    create_editorder_timer();
    if ($("input.creditappduedate").length==1) {
        $("input.creditappduedate").datepicker({
            autoclose: true
        });
    }
    // Date Pichek for dates
    $("#event_date").datepicker({
        autoclose: true,
        todayHighlight: true
    });
}

function init_orderdata_change() {
    $("input.ordercommondata").unbind('change').change(function() {
        var fldname=$(this).data('field');
        var params=new Array();
        params.push({name: 'entity', value: $(this).data('entity')});
        params.push({name: 'fldname', value: fldname});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_order_commondata";
        $("#loader").show();
        $.post(url, params, function(response) {
            if (response.errors=='') {
                // Billing
                if (parseInt(response.data.freshship)==1) {
                    $("input[name='shipcompany']").val(response.data.shipcompany);
                }
                if (parseInt(response.data.freshbill)==1) {
                    $("input.inpt_billaddressarea[name='company']").val(response.data.billcompany);
                }
                // Update loc time
                update_locperiod(response);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        },'json');
    });
    $("textarea.ordercommondata").unbind('change').change(function() {
        var fldname=$(this).data('field');
        var params=new Array();
        params.push({name: 'entity', value: $(this).data('entity')});
        params.push({name: 'fldname', value: fldname});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_order_commondata";
        $("#loader").show();
        $.post(url, params, function(response) {
            if (response.errors=='') {
                // Update loc time
                update_locperiod(response);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        },'json');
    });
    $(".btn_update").unbind('click').click(function(){
        var msg=$('textarea[data-field="update"]').val();
        var url="/leadordernew/newmsgupdate";
        var params=new Array();
        params.push({name: 'newmsg', value: msg});
        params.push({name: 'updarebd', value: 1});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        $.post(url,params, function(response){
            if (response.errors=='') {
                $("#orddtls_historybox").empty().html(response.data.content);
                $("textarea[data-field='update']").val('');
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');

    });
    $(".orderfindata").unbind('change').change(function() {
        var fldname=$(this).data('field');
        var params=new Array();
        params.push({name: 'entity', value: $(this).data('entity')});
        params.push({name: 'fldname', value: fldname});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_order_findata";
        $("#loader").show();
        $.post(url, params, function(response) {
            if (response.errors=='') {
                $(".itemsubtotal_price").empty().html(response.data.item_cost);
                $(".ordtotal_price").empty().html(response.data.revenue);
                $("#ordertotalprofit").empty().html(response.data.profitview);
                update_locperiod(response);
                $("#loader").hide();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        }, 'json');
    });
    $("#samebilladdress").unbind('change').change(function (){
        var newval = 0;
        if ($(this).prop('checked')==true) {
            newval = 1;
        }
        var params = new Array();
        params.push({name: 'entity', value: 'order'});
        params.push({name: 'fldname', value: 'showbilladdress'});
        params.push({name: 'newval', value: newval});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_order_commondata";
        $.post(url, params, function(response) {
            if (response.errors=='') {
                if (newval == 0) {
                    $("#showorderbillingaddress").show();
                } else {
                    $("#showorderbillingaddress").hide();
                }
            } else {
                show_error(response);
            }
        },'json');
    });
}

function init_contacts_change() {
    $("input.contactdata").unbind('change').change(function() {
        var fldname=$(this).data('fld');
        var contact=$(this).data('contact');
        var params=new Array();
        params.push({name: 'fldname', value:fldname});
        params.push({name: 'contact', value:contact});
        params.push({name: 'newval', value:$(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_contact";
        $.post(url, params, function(response){
            if (response.errors=='') {
                if (fldname==='contact_emal') {
                    if (parseInt(response.data.locstatus)===1) {
                        $("input.contactdatachk[data-contact='"+contact+"']").prop('checked',false).prop('disabled',true);
                    } else {
                        $("input.contactdatachk[data-contact='"+contact+"']").prop('disabled',false).prop('checked',true);
                    }
                }
                // Update phone by formated value
                if (fldname==='contact_phone') {
                    $("input.contactdata[data-contact='"+contact+"'][data-fld='contact_phone']").val(response.data.contact_phone);
                }
                // Update Shipping address Name
                if (parseInt(response.data.freshship)==1) {
                    $("input.inpt_addressarea[data-fld='ship_contact']").val(response.data.shipcontact);
                }
                // Update billing address Name
                if (parseInt(response.data.freshbill)==1) {
                    $("input.inpt_addressarea[data-field='customer_name']").val(response.data.billcontact);
                }
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    $("input.contactdatachk").unbind('change').change(function() {
        var fldname=$(this).data('fld');
        var contact=$(this).data('contact');
        var newval = 0;
        if ($(this).prop('checked')==true) {
            newval = 1;
        }
        var params=new Array();
        params.push({name: 'fldname', value:fldname});
        params.push({name: 'contact', value:contact});
        params.push({name: 'newval', value: newval});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_contact";
        $.post(url, params, function(response) {
            if (response.errors=='') {
                update_locperiod(response);
            } else {
                show_error(response);
            }
        },'json');
    });
}

function init_addneworderitem() {
    // Add color
    $(".adddata_color").find("span.addnewcolor").unbind('click').click(function () {
        var orderitem_id = $(this).data('orderitem');
        var params = new Array();
        params.push({name: 'item_id', value: $(this).val()});
        params.push({name: 'orderitem_id', value: orderitem_id});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url = "/leadordernew/inventoryitem";
        $.post(url, params, function (response) {
            if (response.errors == '') {
                $(".orderitem_inventoryview").empty().html(response.data.content);
                $(".orderitem_inventoryview").show();
                init_inventory_select(orderitem_id, 'new');
            } else {
                show_error(response);
            }
        }, 'json');
    });
    // New Item selected
    $('select.addnewitem').change(function () {
        // Save item
        var orderitem_id = $(this).data('orderitem');
        var params = new Array();
        params.push({name: 'item_id', value: $(this).val()});
        params.push({name: 'orderitem_id', value: orderitem_id});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url = "/leadordernew/saveneworderitem";
        $.post(url, params, function (response) {
            if (response.errors == '') {
                $(".adddata_color").empty().html(response.data.outcolors);
                // $(".items_content_addprint").css('visibility','visible');
                init_addneworderitem();
                // Open color select
                if (parseInt(response.data.special)==0) {
                    // if (response.data.brand == 'SR') {
                    if (parseInt(response.data.inventoryitem) == 1) {
                        $(".adddata_qty").empty().html(response.data.qty).css('visibility','hidden');
                        $(".adddata_price").empty().html(response.data.price).css('visibility','hidden');
                        $("span.addnewcolor").trigger('click');
                    } else {
                        // Focus on
                        $(".adddata_color").find("select.orderitemcolors").focus();
                        $(".adddata_qty").empty().html(response.data.qty).css('visibility','visible');
                        $(".adddata_price").empty().html(response.data.price).css('visibility','visible');
                        init_addneworderitem();
                    }
                } else {
                    $(".adddata_qty").empty().html(response.data.qty).css('visibility','visible');;
                    $(".adddata_price").empty().html(response.data.price).css('visibility','visible');;
                    // Focus on QTY
                    $(".adddata_qty").find('input.orderitem_qty').focus();
                    $(".items_content_addprint").css('visibility','visible');
                    init_addneworderitem();
                }
                $("input[data-field='mischrg_label1']").val(response.data.mischrg_label1);
                $("input[data-field='mischrg_val1']").val(response.data.mischrg_value1);
            } else {
                show_error(response);
            }
        }, 'json');
    });
    $(".adddata_qty").find('input.orderitem_qty').unbind('change').change(function () {
        var orderitem_id = $(this).data('orderitem');
        var params = Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'orderitem_id', value: orderitem_id});
        params.push({name: 'paramname', value: 'qty'})
        params.push({name: 'newval', value: $(this).val()});
        var url = "/leadordernew/saveneworderitemparam";
        $.post(url, params, function (response) {
            if (response.errors == '') {
                $(".adddata_price").empty().html(response.data.price).css('visibility','visible');
                $(".adddata_price").find('input.orderitem_price').focus();
                $(".adddata_subtotal").css('visibility','visible');
                $(".items_content_addprint").css('visibility','visible');
                init_addneworderitem();
            } else {
                show_error(response);
            }
        }, 'json');
    });
    $(".adddata_price").find('input.orderitem_price').unbind('change').change(function () {
        var orderitem_id = $(this).data('orderitem');
        var params = Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'orderitem_id', value: orderitem_id});
        params.push({name: 'paramname', value: 'price'})
        params.push({name: 'newval', value: $(this).val()});
        var url = "/leadordernew/saveneworderitemparam";
        $.post(url, params, function (response) {
            if (response.errors == '') {
                // Init Print Details
                $(".items_content_addprint").trigger('click');
                init_addneworderitem();
            } else {
                show_error(response);
            }
        }, 'json');
    });
    $(".adddata_price").find('input.orderitem_price').on('keydown', function(event){
        let key = (event.keyCode ? event.keyCode : event.which);
        if (key==13) {
            $(".items_content_addprint").trigger('click');
        } else if (key==9) {
            $(".items_content_addprint").trigger('click');
        }
    });
    $(".items_content_addprint").unbind('click').click(function(){
        var orderitem_id = $(this).data('orderitem');
        var params = Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'orderitem_id', value: orderitem_id});
        params.push({name: 'edit', value: 1});
        var url = "/leadordernew/neworderitemimprints";
        $.post(url, params, function (response){
            if (response.errors=='') {
                // Print details
                $(".imprintdetails_popup").empty().html(response.data.imprintview).show();
                init_imprint_details();
            } else {
                show_error(response);
            }
        },'json');
    });
    // Cancel add item
    // $(".adddata_cancel").unbind('click').click(function (){
    //     if (confirm('Cancel Add New Item?')==true) {
    //         var orderitem_id = $(this).data('orderitem');
    //         var params = Array();
    //         params.push({name: 'ordersession', value: $("input#ordersession").val()});
    //         params.push({name: 'orderitem_id', value: orderitem_id});
    //         var url = "/leadorder/cancelneworderitem";
    //         $.post(url, params, function (response) {
    //             if (response.errors == '') {
    //                 $("div#orderitemdataarea").empty().html(response.data.items_content);
    //                 if (parseInt(response.data.newitem)==1) {
    //                     leadordernewitem();
    //                 } else {
    //                     $(".addleadorderitem").show();
    //                 }
    //                 $("input#loctimeout").val(response.data.loctime);
    //                 init_onlineleadorder_edit();
    //             } else {
    //                 show_error(response);
    //             }
    //         }, 'json');
    //     }
    // });
}

// Color for Inventory items
function init_inventory_select(orderitem_id, item_id) {
    $(".orderitem_inventoryview_body").find('div.datarow').hover(
        function () {
            $(this).find('div.inventorycolor').addClass('selected');
            $(this).find('div.inventorydatacell').addClass('selected');
        },
        function () {
            $(this).find('div.inventorycolor').removeClass('selected');
            $(this).find('div.inventorydatacell').removeClass('selected');
        }
    );
    $(".orderitem_inventoryview_body").find('div.datarow').unbind('click').click(function(){
        var url="/leadordernew/saveneworderitemparam";
        var params = Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        if (item_id!='new') {
            var colorname = $(this).data('itemcolor');
            params.push({name: 'order_item', value: orderitem_id})
            params.push({name: 'item', value: item_id});
            params.push({name: 'entity', value: 'item'});
            params.push({name: 'fldname', value: 'item_color'})
            url = "/leadordernew/change_itemparams";
        } else {
            params.push({name: 'orderitem_id', value: orderitem_id});
            params.push({name: 'paramname', value: 'color'})
        }
        params.push({name: 'newval', value: $(this).data('itemcolor')});
        $.post(url, params, function (response){
            if (response.errors=='') {
                $(".orderitem_inventoryview").hide();
                if (item_id=='new') {
                    $(".adddata_color").empty().html(response.data.outcolors);
                    $(".adddata_qty").css('visibility','visible');
                    $(".adddata_qty").find('input.orderitem_qty').focus();
                    init_addneworderitem();
                } else {
                    $(".addnewcolor[data-orderitem='"+orderitem_id+"'][data-item='"+item_id+"']").empty().html(colorname);
                    $("input[data-orderitem='"+orderitem_id+"'][data-item='"+item_id+"'][data-fld='item_qty']").focus();
                    if ($(".orderitem_inventoryview_close").length==0) {
                    }
                    init_onlineleadorder_edit();
                }
            } else {
                show_error(response);
            }
        },'json');
    });
    $(".orderitem_inventoryview_close").unbind('click').click(function () {
        $(".orderitem_inventoryview").hide();
        init_onlineleadorder_edit();
    });
}

// Manage Imprint details
function init_imprint_details() {
    $(".imprintdetailsclose").unbind('click').click(function(){
        $(".imprintdetails_popup").empty().hide();
    });
    $("input.locationactive").unbind('click').click(function(){
        var params=new Array();
        var newval=0;
        if ($(this).prop('checked')==true) {
            newval=1;
        }
        var details=$(this).data('details');
        params.push({name:'newval', value: newval});
        params.push({name:'fldname', value: 'active'});
        params.push({name:'details', value: details});
        params.push({name:'imprintsession', value: $("input#imprintsession").val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        // Save Params
        change_imprint_details(params);
    });
    $("select.locationtype").unbind('change').change(function(){
        var params=new Array();
        var details=$(this).data('details');
        params.push({name:'newval', value: $(this).val()});
        params.push({name:'fldname', value: 'imprint_type'});
        params.push({name:'details', value: details});
        params.push({name:'imprintsession', value: $("input#imprintsession").val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        // Save Params
        change_imprint_details(params);
    });
    $("input.imprintrepeatnote").unbind('change').change(function(){
        var params=new Array();
        var details=$(this).data('details');
        params.push({name:'newval', value: $(this).val()});
        params.push({name:'fldname', value: 'repeat_note'});
        params.push({name:'details', value: details});
        params.push({name:'imprintsession', value: $("input#imprintsession").val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        // Save Params
        change_imprint_details(params);
    });
    $("select.imprintcolorschoice").unbind('change').change(function(){
        var params=new Array();
        var details=$(this).data('details');
        params.push({name:'newval', value: $(this).val()});
        params.push({name:'fldname', value: 'num_colors'});
        params.push({name:'details', value: details});
        params.push({name:'imprintsession', value: $("input#imprintsession").val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        // Save Params
        change_imprint_details(params);
    });
    $("input.imprintprice").unbind('change').change(function(){
        var params=new Array();
        var details=$(this).data('details');
        params.push({name:'newval', value: $(this).val()});
        params.push({name:'fldname', value: $(this).data('fldname')});
        params.push({name:'details', value: details});
        params.push({name:'imprintsession', value: $("input#imprintsession").val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        // Save Params
        change_imprint_details(params);
    });
    // Repeat Note
    $("div.repeatdetail.active").unbind('click').click(function(){
        var detail=$(this).data('details');
        edit_imprintnote(detail);
    })
    $("select.imprintlocationchoice").unbind('change').change(function(){
        var params=new Array();
        var details=$(this).data('details');
        params.push({name:'newval', value: $(this).val()});
        params.push({name:'fldname', value: 'location_id'});
        params.push({name:'details', value: details});
        params.push({name:'imprintsession', value: $("input#imprintsession").val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        // Save Params
        change_imprint_details(params);
    });
    $("input.orderblankchk").unbind('change').change(function(){
        var newval=0;
        if ($(this).prop('checked')==true) {
            newval=1;
        }
        var params=new Array();
        params.push({name:'newval', value:newval});
        params.push({name:'imprintsession', value: $("input#imprintsession").val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/imprintdetails_blankorder";
        $.post(url, params,function(response){
            if (response.errors=='') {
                if (newval==1) {
                    $("input.locationactive").each(function(){
                        $(this).prop('checked',false);
                        $(this).parent('div').parent('div.imprintlocdata').removeClass('active');
                    });
                    $("select.locationtype").prop('disabled', true);
                    $("div.repeatdetail").removeClass('active');
                    $("select.imprintcolorschoice").prop('disabled',true);
                    $("select.imprintlocationchoice").prop('disabled', true);
                }
                $("input#loctimeout").val(response.data.loctime);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });

    $("div.revertimprintdetailsdata").unbind('click').click(function(){
        $(".imprintdetails_popup").empty().hide();
        init_onlineleadorder_edit();
    });

    $(".saveimprintdetailsdata").unbind('click').click(function(){
        save_imprint_details();
    });
}

// Save changes in imprint details
function change_imprint_details(params) {
    var url="/leadordernew/imprintdetails_change";
    $.post(url, params, function(response){
        if (response.errors=='') {
            if (response.data.fldname=='active') {
                var details=response.data.details;
                var newval=response.data.newval;
                activate_imprint_details(details, newval);
            } else if (response.data.fldname=='num_colors') {
                var details=response.data.details;
                var newval=parseInt(response.data.newval);
                $("input.imprintprice[data-details='"+details+"']").prop('disabled',true);
                $("input.imprintprice[data-details='"+details+"'][data-fldname='extra_cost']").prop('disabled',false);
                // Lock print prices
                if (newval==5) {
                    $("input.imprintprice[data-details='"+details+"'][data-fldname='print_1']").prop('disabled',false);
                    $("input.imprintprice[data-details='"+details+"'][data-fldname='setup_1']").prop('disabled',false);
                } else {
                    for (i=1; i<=newval; i++) {
                        $("input.imprintprice[data-details='"+details+"'][data-fldname='print_"+i+"']").prop('disabled',false);
                        $("input.imprintprice[data-details='"+details+"'][data-fldname='setup_"+i+"']").prop('disabled',false);
                    }
                }
            } else if (response.data.fldname=='imprint_type') {
                if (response.data.newval=='REPEAT') {
                    // $("div.repeatdetail[data-details='"+response.data.details+"']").addClass('active').removeClass('full').addClass(response.data.class);
                    var brand = $("#imprinteitbrand").val();
                    // if (brand!=='SR') {
                    for (i=1; i<=4; i++) {
                        $("input.imprintprice[data-details='"+response.data.details+"'][data-fldname='setup_"+i+"']").val(response.data.setup);
                    }
                    // }
                    $("input.imprintrepeatnote[data-details='"+response.data.details+"']").prop('disabled',false);
                    $("input.imprintrepeatnote[data-details='"+response.data.details+"']").focus();
                } else {
                    // $("div.repeatdetail[data-details='"+response.data.details+"']").removeClass('active').removeClass('full');
                    for (i=1; i<=4; i++) {
                        $("input.imprintprice[data-details='"+response.data.details+"'][data-fldname='setup_"+i+"']").val(response.data.setup);
                    }
                    $("input.imprintrepeatnote[data-details='"+response.data.details+"']").prop('disabled',true);
                }
            }
            init_imprint_details();
            update_locperiod(response);
            init_onlineleadorder_edit();
        } else {
            show_error(response);
        }
    },'json');
}

/* Activate / deactivate imprint details */
function activate_imprint_details(details, newval) {
    if (newval==1) {
        // Activate location
        $("input.orderblankchk").prop('checked',false);
        $("div.imprintlocdata[data-details='"+details+"']").addClass('active');
        $("select.locationtype[data-details='"+details+"']").prop('disabled',false);
        if ($("select.locationtype[data-details='"+details+"']").val()=='REPEAT') {
            $("input.imprintrepeatnote[data-details='"+details+"']").prop('disabled',false);
        } else {
            $("input.imprintrepeatnote[data-details='"+details+"']").prop('disabled',true);
        }
        $("select.imprintcolorschoice[data-details='"+details+"']").prop('disabled',false);
        $("input.imprintprice[data-details='"+details+"']").prop('disabled',true);
        // Lock print prices
        var colors=$("select.imprintcolorschoice[data-details='"+details+"']").val();
        if (parseInt(colors)==5) {
            $("input.imprintprice[data-details='"+details+"'][data-fldname='print_1']").prop('disabled',false);
            $("input.imprintprice[data-details='"+details+"'][data-fldname='setup_1']").prop('disabled',false);
        } else {
            for (i=1; i<=colors; i++) {
                $("input.imprintprice[data-details='"+details+"'][data-fldname='print_"+i+"']").prop('disabled',false);
                $("input.imprintprice[data-details='"+details+"'][data-fldname='setup_"+i+"']").prop('disabled',false);
            }
        }
        $("select.imprintlocationchoice[data-details='"+details+"']").prop('disabled',false);
        $("input.imprintprice[data-details='"+details+"'][data-fldname='extra_cost']").prop('disabled',false);
    } else {
        // Deactivate location
        $("div.imprintlocdata[data-details='"+details+"']").removeClass('active');
        $("input.imprintrepeatnote[data-details='"+details+"']").prop('disabled',true);
        $("select.locationtype[data-details='"+details+"']").prop('disabled',true);
        $("select.imprintcolorschoice[data-details='"+details+"']").prop('disabled',true);
        $("input.imprintprice[data-details='"+details+"']").prop('disabled',true);
        $("select.imprintlocationchoice[data-details='"+details+"']").prop('disabled',true);
        $("input.imprintprice[data-details='"+details+"'][data-fldname='extra_cost']").prop('disabled',true);
    }
}

/* Edit Repeat Note */
function edit_imprintnote(detail) {
    var params=new Array();
    params.push({name:'imprintsession', value: $("input#imprintsession").val()});
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    params.push({name:'details', value: detail});
    var url = '/leadordernew/edit_repeatnote';
    $.post(url, params, function (response) {
        if (response.errors=='') {
            $(".imprintdetail_repeat_note").empty().html(response.data.content).show();
            init_edit_repeatnote(detail);
        } else {
            show_error(response);
        }
    },'json');
}

function init_edit_repeatnote(detail) {
    $("div.order_itemedit_save").unbind('click').click(function(){
        var note=$("input#repeatnotevalue").val();
        if (note=='') {
            alert('Enter Repeat Note');
        } else {
            var params=new Array();
            params.push({name:'detail_id', value: detail});
            params.push({name:'imprintsession', value: $("input#imprintsession").val()});
            params.push({name:'ordersession', value: $("input#ordersession").val()});
            params.push({name:'repeat_note',  value: note});
            var url="/leadordernew/repeatnote_save";
            $.post(url,params, function(response){
                if (response.errors=='') {
                    $(".imprintdetail_repeat_note").empty().hide();
                    $("div.repeatdetail[data-details='"+detail+"']").addClass('full');
                    init_imprint_details();
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
}

/* Save Imprint details */
function save_imprint_details() {
    var url='/leadordernew/save_imprintdetails';
    var params=new Array();
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    params.push({name:'imprintsession', value: $("input#imprintsession").val()});
    $("#loader").show();
    $.post(url, params , function(response){
        if (response.errors=='') {
            // $("#artNextModal").modal('hide');
            $(".imprintdetails_popup").empty().hide();
            $("#orderitemsarea").empty().html(response.data.itemsview);
            $(".ordtotal_price").empty().html(response.data.order_revenue);
            $(".itemsubtotal_price").empty().html(response.data.item_subtotal);
            $(".balancedueblock").empty().html(response.data.total_due);
            $("#ordertotalprofit").empty().html(response.data.profitview);
            $("#trackcodesarea").empty().html(response.data.tracking);
            // ship date
            if (parseInt(response.data.shipadmin)==1) {
                $("#arrive_date").val(response.data.arrivedate);
                $("#shipdate").val(response.data.shipdata);
            } else {
                $(".ord_datebox[data-fld='out_shipdate']").empty().html(response.data.shipdata);
                $(".ord_datebox[data-fld='out_arrivedate']").empty().html(response.data.arrivedate);
            }
            // dates
            if (parseInt(response.data.cntshipaddr)==1) {
                $(".groupdates_box[data-fld='shipdate']").empty().html(response.data.shipdateaddr);
                $(".groupdates_box[data-fld='arrive_date']").empty().html(response.data.arrivdateaddr);
                // $(".groupdates_box[data-fld='shipdate']").empty().html(response.data.shipdateaddr);
                $("input[data-fld='shipping']").val(response.data.shipping);
                if (parseInt(response.data.shiprebuild)==1) {
                    $("#shipaddresrusharea").empty().html(response.data.rushview);
                    $("input[data-fld='rush_price']").val(response.data.rush_price);
                }
            }
            $(".fulflmship_inptdate").datepicker({
                autoclose: true,
                todayHighlight: true
            });
            // init_leadorderparts_scrolls();
            update_locperiod(response);
            init_onlineleadorder_edit();
            $("#loader").hide();
        } else {
            $("#loader").hide();
            show_error(response);
        }
    },'json');
}


function leadordernewitem() {
    $('select.addnewitem').select2({
        dropdownParent: $('#modalLeadOrder'),
        matcher: matchStart,
    });
    $('select.addnewitem').focus(function(){
        $(".addnewitem").select2('open');
        $("input.select2-search__field").focus();
    });
}

// Edit order items
function init_orderitem_manage() {
    // Inventory color change
    $(".tblitems_color").find("span.addnewcolor").unbind('click').click(function () {
        var orderitem_id = $(this).data('orderitem');
        var item_id = $(this).data('item');
        var params = new Array();
        params.push({name: 'item_id', value: item_id});
        params.push({name: 'orderitem_id', value: orderitem_id});
        params.push({name: 'itemstatus', value: 1});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url = "/leadordernew/inventoryitem";
        $.post(url, params, function (response) {
            if (response.errors == '') {
                $(".orderitem_inventoryview").empty().html(response.data.content);
                $(".orderitem_inventoryview").show();
                init_inventory_select(orderitem_id, item_id);
            } else {
                show_error(response);
            }
        }, 'json');
    });
    // Item params change (color, qty, price)
    $(".orderitemdata").unbind('change').change(function () {
        var orderitem_id = $(this).data('orderitem');
        var item_id = $(this).data('item');
        var params = new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'entity', value: 'item'});
        params.push({name: 'order_item', value: orderitem_id});
        params.push({name: 'item', value: item_id});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()});
        var url = '/leadordernew/change_itemparams';
        $("#loader").show();
        $.post(url, params, function (response){
            if (response.errors=='') {
                // Change Price
                a=response.data.item_price;
                for (index = 0; index < a.length; ++index) {
                    var price=a[index].split('|');
                    $("input.orderitemdata[data-orderitem='"+orderitem_id+"'][data-item='"+price[0]+"'][data-fld='item_price']").val(price[1]);
                }
                var a =response.data.subtotals;
                for (index = 0; index < a.length; ++index) {
                    var price=a[index].split('|');
                    $("div.tblitems_subtotal[data-orderitem='"+orderitem_id+"'][data-item='"+price[0]+"']").empty().html(price[1]);
                }
                if (parseInt(response.data.warning)==1) {
                    // Init warning message
                    init_confirmshipcost(response.data.shipwarn);
                }
                $(".itemimprintdetailsarea[data-orderitem='"+orderitem_id+"']").empty().html(response.data.imprint_content);
                // Track codes
                if (parseInt(response.data.trackcode)==1) {
                    $("#trackcodesarea").empty().html(response.data.tracking);
                    $(".fulflmship_inptdate").datepicker({
                        autoclose: true,
                        todayHighlight: true
                    });
                }
                // Revenue
                $(".ordtotal_price").empty().html(response.data.order_revenue);
                $(".itemsubtotal_price").empty().html(response.data.item_subtotal);
                // Total due
                $(".balancedueblock").empty().html(response.data.total_due);
                // Profit
                $("#ordertotalprofit").empty().html(response.data.profit_content);
                // Tax
                $(".inptpaymentdata[data-fld='sales_tax']").val(response.data.tax);
                // Shipping
                $(".inptpaymentdata[data-fld='shipping']").val(response.data.shipping);
                // Ship details
                if (parseInt(response.data.shipcalc)==1) {
                    if (parseInt(response.data.cntaddr)==1) {
                        $("#shipaddrescostarea").empty().html(response.data.shiprates);
                    } else {

                    }
                }
                update_locperiod(response);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        },'json');
    });
    // Click Print details
    $('.orderitemimprint').unbind('click').click(function () {
        var orderitem_id = $(this).data('orderitem');
        var params = Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'orderitem_id', value: orderitem_id});
        params.push({name: 'edit', value: 1});
        var url = "/leadordernew/neworderitemimprints";
        $.post(url, params, function (response){
            if (response.errors=='') {
                // Print details
                $(".imprintdetails_popup").empty().html(response.data.imprintview).show();
                init_imprint_details();
            } else {
                show_error(response);
            }
        },'json');
    });
    //
    $(".tditems_trash").unbind('click').click(function () {
        // Delete item
        var orderitem_id = $(this).data('orderitem');
        var item = $(this).data('item');
        var itemname = $(this).data('itemname');
        var rowqty = $("input[data-orderitem='"+orderitem_id+"'][data-item='"+item+"'][data-fld='item_qty']").val();
        var msg = 'Delete '+itemname+' (QTY - '+rowqty+')?';
        if (confirm(msg)==true) {
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'orderitem_id', value: orderitem_id});
            params.push({name: 'item', value: item});
            var url = '/leadordernew/remove_item_color';
            $("#loader").show();
            $.post(url, params, function (response) {
                if (response.errors=='') {
                    $("#loader").hide();
                    $("#orderitemsarea").empty().html(response.data.itemsview);
                    $(".ordtotal_price").empty().html(response.data.order_revenue);
                    $(".itemsubtotal_price").empty().html(response.data.item_subtotal);
                    $(".balancedueblock").empty().html(response.data.total_due);
                    $("#ordertotalprofit").empty().html(response.data.profitview);
                    $("#trackcodesarea").empty().html(response.data.tracking);
                    // Date track
                    $(".fulflmship_inptdate").datepicker({
                        autoclose: true,
                        todayHighlight: true
                    });
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                } else {
                    show_error(response);
                    $("#loader").hide();
                }
            },'json');
        }
    });
    // Add color
    $("span.addorderitemcolor").unbind('click').click(function () {
        var orderitem_id = $(this).data('orderitem');
        var params = Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'order_item', value: orderitem_id});
        params.push({name: 'edit', value: 1});
        var url = "/leadordernew/add_itemcolor";
        $("#loader").show();
        $.post(url, params, function (response){
            if (response.errors=='') {
                $("#orderitemsarea").empty().html(response.data.itemsview);
                $("input#loctimeout").val(response.data.loctime);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        },'json');
    })
    // Add Item
    $("div.addnewitem").unbind('click').click(function () {
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/preparenewitem";
        $.post(url,params,function(response) {
            if (response.errors=='') {
                $(".lastitemrow").empty().html(response.data.content);
                setTimeout(leadordernewitem, 500);
                init_addneworderitem();
            } else {
                show_error(response);
            }
        },'json');
    });
    // Show inventory
    $(".inventorycolorshow").unbind('click').click(function () {
        var params = new Array();
        params.push({name: 'item_id', value: $(this).data('item')});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url = '/leadordernew/showinventory';
        $.post(url, params, function (response){
            if (response.errors=='') {
                $(".orderitem_inventoryview").empty().html(response.data.content);
                $(".orderitem_inventoryview").show();
                $(".orderitem_inventoryview_close").unbind('click').click(function (){
                    $(".orderitem_inventoryview").hide();
                });
            } else {
                show_error(response);
            }
        },'json');
    });
    // Change tracking
    $(".trackdatainpt").unbind('change').change(function (){
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'tracking', value: $(this).data('track')});
        params.push({name: 'order_item_id', value: $(this).data('item')});
        params.push({name: 'item_color', value: $(this).data('color')});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()});
        var url = "/leadordernew/updatetrackqtyinfo";
        $.post(url, params, function (response) {
            if (response.errors=='') {
                $("#trackcodesarea").empty().html(response.data.content);
                // Date track
                $(".fulflmship_inptdate").datepicker({
                    autoclose: true,
                    todayHighlight: true
                });
                $("input#loctimeout").val(response.data.loctime);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    $(".fulflmship_inptcarrier").unbind('change').change(function(){
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'tracking', value: $(this).data('track')});
        params.push({name: 'order_item_id', value: $(this).data('item')});
        params.push({name: 'item_color', value: $(this).data('color')});
        params.push({name: 'fldname', value: 'trackservice'});
        params.push({name: 'newval', value: $(this).val()});
        var url = "/leadordernew/updatetrackqtyinfo";
        $.post(url, params, function (response) {
            if (response.errors=='') {
                $("input#loctimeout").val(response.data.loctime);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    $(".fulflmshipping_addnew").unbind('click').click(function () {
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'order_item_id', value: $(this).data('item')});
        params.push({name: 'item_color', value: $(this).data('color')});
        var url = '/leadordernew/newtrackcode';
        $.post(url, params, function (response) {
            if (response.errors=='') {
                $("#trackcodesarea").empty().html(response.data.content);
                // Date track
                $(".fulflmship_inptdate").datepicker({
                    autoclose: true,
                    todayHighlight: true
                });
                // $(".trackqtyinpt[data-orderitem='"+orderitem+"'][data-track='"+response.data.tracking+"'][data-color='"+itemcolor+"']").focus();
                $("input#loctimeout").val(response.data.loctime);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    })
}

function init_confirmshipcost(content) {
    $(".confirmshipcost_container").empty().html(content);
    $(".shipcostwarningarea").show();
    $("#shipcostwarningareaclose").unbind('click').click(function () {
        $(".shipcostwarningarea").hide();
    });
    /* Init restore shipcost */
    $("div.restoreoldshipcost").unbind('click').click(function(){
        var fldname='shipping';
        var newval=$("input#orderoldshipcostvalue").val();
        // Change Shipcost input
        $(".inptpaymentdata[data-fld='shipping']").val(response.data.shipping);
        var params=new Array();
        params.push({name: 'entity', value:'order'});
        params.push({name: 'fldname', value: 'shipping'});
        params.push({name: 'newval', value: $("input#orderoldshipcostvalue").val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_order_findata";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                if (parseInt($("#citychangevalid").val())!==0) {
                    // Send info to change City URL
                    var paramcity = new Array();
                    paramcity.push({name: 'shipadr', value: $("#citychangevalid").val()});
                    paramcity.push({name: 'fldname', value: 'city'});
                    paramcity.push({name: 'newval', value: $("select.validcity").val()});
                    paramcity.push({name: 'ordersession', value: $("input#ordersession").val()});
                    var cityurl = '/leadordernew/change_shipadrress';
                    $.post(cityurl, paramcity, function(response) {
                        if (response.errors=='') {
                            $(".ship_tax_input1[data-shipadr='"+$("#citychangevalid").val()+"']").val($("select.validcity").val());
                            // ??? Other parameters
                            $("input#loctimeout").val(response.data.loctime);
                            init_onlineleadorder_edit();
                        }
                    },'json');
                }
                // $("#artNextModal").modal('hide');
                $(".shipcostwarningarea").hide();
                // Revenue
                $(".ordtotal_price").empty().html(response.data.revenue);
                // Item Subtotal
                $(".itemsubtotal_price").empty().html(response.data.item_cost);
                // Total due
                $(".balancedueblock").empty().html(response.data.total_due);
                // Profit
                $("#ordertotalprofit").empty().html(response.data.profitview);
                // Tax
                // $(".inptpaymentdata[data-fld='sales_tax']").val(response.data.tax);
                // Shipping
                // $(".inptpaymentdata[data-fld='shipping']").val(response.data.shipping);

                // if (response.data.ordersystem=='new') {
                //     openbalancemanage(response.data.balanceopen);
                // }
                $("input#loctimeout").val(response.data.loctime);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    $("div.leavenewshipcost").unbind('click').click(function(){
        if (parseInt($("#citychangevalid").val())!==0) {
            // Send info to change City URL
            var paramcity = new Array();
            paramcity.push({name: 'shipadr', value: $("#citychangevalid").val()});
            paramcity.push({name: 'fldname', value: 'city'});
            paramcity.push({name: 'newval', value: $("select.validcity").val()});
            paramcity.push({name: 'ordersession', value: $("input#ordersession").val()});
            var cityurl = '/leadordernew/change_shipadrress';
            $.post(cityurl, paramcity, function(response) {
                if (response.errors=='') {
                    $(".ship_tax_input1[data-shipadr='"+$("#citychangevalid").val()+"']").val($("select.validcity").val());
                    // ?? Other parameters
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                }
            },'json');
        }
        $(".shipcostwarningarea").hide();
        init_onlineleadorder_edit();
    });
    $("div.confirmshipcost_container").find('div.shipoption').unbind('click').click(function(){
        var stype="old";
        if ($(this).hasClass('newship')) {
            stype='new';
        }
        $("div.confirmshipcost_container").find('div.shipoption').empty().html('<i class="fa fa-circle-o" aria-hidden="true"></i>');
        if (stype=='new') {
            $("div.confirmshipcost_container").find('div.newship').empty().html('<i class="fa fa-check-circle-o" aria-hidden="true"></i>');
        } else {
            $("div.confirmshipcost_container").find('div.oldship').empty().html('<i class="fa fa-check-circle-o" aria-hidden="true"></i>');
        }
        $("#shiptypeselect").val(stype);
    });
    $("div.confirmshipcost_container").find('div.savewarning').find('img').unbind('click').click(function () {
        if (parseInt($("#citychangevalid").val())!==0) {
            // Send info to change City URL
            var paramcity = new Array();
            paramcity.push({name: 'shipadr', value: $("#citychangevalid").val()});
            paramcity.push({name: 'fldname', value: 'city'});
            paramcity.push({name: 'newval', value: $("select.validcity").val()});
            paramcity.push({name: 'ordersession', value: $("input#ordersession").val()});
            var cityurl = '/leadordernew/change_shipadrress';
            $.post(cityurl, paramcity, function(response) {
                if (response.errors=='') {
                    $(".ship_tax_input1[data-shipadr='"+$("#citychangevalid").val()+"']").val($("select.validcity").val());
                    // ?? other parameters
                    $("input#loctimeout").val(response.data.loctime);
                    init_onlineleadorder_edit();
                }
            },'json');
        }
        if (parseInt($("#warnshipchange").val())>0 && $("#shiptypeselect").val()=='old') {
            var params=new Array();
            var url="/leadordernew/change_order_findata";
            var newval=$("input#orderoldshipcostvalue").val();
            // Change Shipcost input
            $("input.shippingcost").val(newval);
            var params=new Array();
            params.push({name: 'entity', value:'order'});
            params.push({name: 'fldname', value: 'shipping'});
            params.push({name: 'newval', value: $("input#orderoldshipcostvalue").val()});
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            $("#loader").show();
            $.post(url, params, function(response){
                if (response.errors=='') {
                    // Revenue
                    $(".ordtotal_price").empty().html(response.data.revenue);
                    // Item Subtotal
                    $(".itemsubtotal_price").empty().html(response.data.item_cost);
                    // Total due
                    $(".balancedueblock").empty().html(response.data.total_due);
                    // Profit
                    $("#ordertotalprofit").empty().html(response.data.profitview);
                    // // Tax
                    // $(".inptpaymentdata[data-fld='sales_tax']").val(response.data.tax);
                    // // Shipping
                    // $(".inptpaymentdata[data-fld='shipping']").val(response.data.shipping);

                    // if (response.data.ordersystem=='new') {
                    //     openbalancemanage(response.data.balanceopen);
                    // }
                    $("input#loctimeout").val(response.data.loctime);
                    $("#loader").hide();
                } else {
                    $("#loader").hide();
                    show_error(response);
                }
            },'json');
        }
        $(".shipcostwarningarea").hide();
        init_onlineleadorder_edit();
    });
}
function init_shipbill_manage() {
    // Shipping Docs
    $(".shipdocs_link").unbind('click').click(function () {
        $(".shipdocview").show();
        init_shipdoc_manage();
        init_shipdocupload();
    });
    $("input.shipblindinpt").unbind('change').change(function (){
        var blindval = 0;
        if ($(this).prop('checked')==true) {
            blindval = 1;
        }
        var params=Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'shipadr', value: $(this).data('address')});
        params.push({name: 'fldname', value: 'ship_blind'});
        params.push({name: 'newval', value: blindval});
        var url="/leadordernew/change_shipadrress";
        $.post(url, params, function(response) {
            if (response.errors=='') {
            } else {
                show_error(response);
            }
        },'json');
    });
    $("select.shipaddresrushlist").unbind('change').change(function (){
        var params=Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'entity', value: 'shipping'});
        params.push({name: 'fldname', value: 'rush_idx'});
        params.push({name: 'newval', value: $("select.shipaddresrushlist").val()});
        var url="/leadordernew/change_order_shipping";
        $("#loader").show();
        $.post(url, params, function(response) {
            if (response.errors=='') {
                show_shipping_changes(response);
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    $("input[data-fld='rush_price']").unbind('change').change(function (){
        var params=Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'entity', value: 'shipping'});
        params.push({name: 'fldname', value: 'rush_price'});
        params.push({name: 'newval', value: $(this).val()});
        var url="/leadordernew/change_order_shipping";
        $("#loader").show();
        $.post(url, params, function(response) {
            if (response.errors=='') {
                show_shipping_changes(response);
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    $("select[name='shipadrcntr']").unbind('change').change(function (){
        var params=Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'shipadr', value: $(this).data('address')});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()});
        var url="/leadordernew/change_shipadrress";
        $("#loader").show();
        $.post(url, params, function (response) {
            if (response.errors=='') {
                show_shippingaddress_changes(response);
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        },'json');
    });
    $("input.inpt_addressarea").unbind('change').change(function (){
        var params=Array();
        var shipaddr = $(this).data('address');
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'shipadr', value: shipaddr});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()});
        var url="/leadordernew/change_shipadrress";
        $("#loader").show();
        $.post(url, params, function (response) {
            if (response.errors=='') {
                // Balance Due
                show_shippingaddress_changes(response);
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        },'json');
    });
    $(".shipstateselect").unbind('change').change(function (){
        var params=new Array();
        var shipaddr = $(this).data('address');
        params.push({name: 'shipadr', value: shipaddr});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_shipadrress";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                show_shippingaddress_changes(response);
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    // Change Rate
    $(".shipaddresratelist").unbind('change').change(function (){
        var params=new Array();
        var shipaddr = $(this).data('address');
        params.push({name: 'shipadr', value: shipaddr});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_shipadrress";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                show_shippingaddress_changes(response);
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    // Change Tax & Shipping
    $(".shiptaxvalueinpt").unbind('change').change(function (){
        var shipaddr = $(this).data('address');
        var params=new Array();
        params.push({name: 'shipadr', value: shipaddr});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_shipadrress";
        $("#loader").show();
        $.post(url, params, function (response) {
            if (response.errors=='') {
                // Balance due
                $(".balancedueblock").empty().html(response.data.total_due);
                // Order Total
                $(".ordtotal_price").empty().html(response.data.order_revenue);
                // Item Subtotal
                $(".itemsubtotal_price").empty().html(response.data.item_subtotal);
                // Profit
                $("#ordertotalprofit").empty().html(response.data.profit_content);
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    });
    // Tax Exception
    $("input.excepttax").unbind('change').change(function() {
        var newval = 0;
        if ($(this).prop('checked') == true) {
            newval = 1;
        }
        var params = new Array();
        params.push({name: 'shipadr', value: $(this).data('address')});
        params.push({name: 'fldname', value: 'tax_exempt'});
        params.push({name: 'newval', value: newval});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url = "/leadordernew/change_shipadrress";
        $("#loader").show();
        $.post(url, params, function (response) {
            if (response.errors == '') {
                show_shippingaddress_changes(response);
                if (newval == 1) {
                    $("select.taxexcept_select[data-address='" + response.data.shipaddress + "']").prop('disabled', false);
                    $("div.taxexceptdoc[data-address='" + response.data.shipaddress + "']").removeClass('nonactive').addClass('active');
                } else {
                    $("select.taxexcept_select[data-address='" + response.data.shipaddress + "']").prop('disabled', true);
                    $("div.taxexceptdoc[data-address='" + response.data.shipaddress + "']").removeClass('active').addClass('nonactive');
                }
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        }, 'json');
    });
    $("select.taxexcept_select").unbind('change').change(function(){
        var params=new Array();
        params.push({name: 'shipadr', value: $(this).data('address')});
        params.push({name: 'fldname', value: 'tax_reason'});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_shipadrress";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                show_shippingaddress_changes(response);
                $("#loader").hide();
                update_locperiod(response);
                init_onlineleadorder_edit();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    // Change date on bottom
    $("input.ord_datebox").unbind('change').change(function() {
        var fldname=$(this).data('fld');
        var params=new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'entity', value: 'shipping'});
        params.push({name: 'fldname', value: fldname});
        params.push({name: 'newval', value: $(this).val()});
        var url="/leadordernew/change_order_shipping";
        $("#loader").show();
        $.post(url, params, function(response) {
            if (response.errors=='') {
                //
                show_shipping_changes(response);
                update_locperiod(response);
                $("#loader").hide();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        }, 'json');
    });
    // Multi address view
    $("div.viewmultishipdetails").unbind('click').click(function(){
        $("div.viewmultishipdetails").unbind('click').click(function(){
            var params= new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'edit', value: 1});
            params.push({name: 'manage', value: 1});
            var url="/leadordernew/multishipview";
            $.post(url,params, function(response){
                if (response.errors=='') {
                    $("#modalMultishipOrder").find('div.modal-body').empty().html(response.data.content);
                    $("#modalMultishipOrder").modal({backdrop: 'static', keyboard: false, show: true});
                    $("#modalMultishipOrder").on('hidden.bs.modal', function (e) {
                        $(document.body).addClass('modal-open');
                    })
                    $("#loader").hide();
                    update_locperiod(response);
                    init_multiaddress_ship();
                    // init_onlineleadorder_edit();
                    if (parseInt($("#ordermapuse").val())==1) {
                        initMapMultiship();
                    }
                } else {
                    show_error(response);
                }
            },'json');
        });
    });
    // Multi address add
    $(".shipaddressadd").unbind('click').click(function(){
        var params= new Array();
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'edit', value: 1});
        params.push({name: 'manage', value: 1});
        var url="/leadordernew/multishipview";
        $.post(url,params, function(response){
            if (response.errors=='') {
                $("#modalMultishipOrder").find('div.modal-body').empty().html(response.data.content);
                $("#modalMultishipOrder").modal({backdrop: 'static', keyboard: false, show: true});
                $("#modalMultishipOrder").on('hidden.bs.modal', function (e) {
                    $(document.body).addClass('modal-open');
                })
                $("#loader").hide();
                update_locperiod(response);
                init_multiaddress_ship();
                // init_onlineleadorder_edit();
                if (parseInt($("#ordermapuse").val())==1) {
                    initMapMultiship();
                }
            } else {
                show_error(response);
            }
        },'json');
    });

    // Billing info
    $("#billing_country").unbind('change').change(function (){
        var params=new Array();
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_billing_address";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                if (parseInt(response.data.statesnew)==1) {
                    $("#billordercntcode").val(response.data.out_country);
                    $("div[data-content='bilstateshow']").empty().html(response.data.stateview);
                    initBillOrderAutocomplete();
                }
                $(".fulladdressview[data-addresstype='billing']").val(response.data.addresscopy);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        },'json');
    });
    $(".inpt_billaddressarea").unbind('change').change(function (){
        var params=new Array();
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_billing_address";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                $(".fulladdressview[data-addresstype='billing']").val(response.data.addresscopy);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        },'json');
    });
    $("#billing_state").unbind('change').change(function (){
        var params=new Array();
        params.push({name: 'fldname', value: 'state_id'});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        var url="/leadordernew/change_billing_address";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                $(".fulladdressview[data-addresstype='billing']").val(response.data.addresscopy);
                init_onlineleadorder_edit();
                $("#loader").hide();
            } else {
                show_error(response);
                $("#loader").hide();
            }
        },'json');
    });
}

function init_shipdoc_manage() {
    $(".shipdocscloseview").unbind('click').click(function () {
        $(".shipdocview").hide();
        init_onlineleadorder_edit();
    });
    $(".removeshipdoc").unbind('click').click(function () {
        if (confirm('Remove Shipping Document?')==true) {
            var shipdoc = $(this).data('shipdoc');
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            params.push({name: 'shipdoc', value: shipdoc});
            var url="/leadordernew/shipdocremove";
            $.post(url, params, function (response){
                if (response.errors=='') {
                    $(".shipdocviewarea").empty().html(response.data.content);
                    $(".shipdocviewtitle").empty().html(response.data.numdocs+' ship docs');
                    $(".shipdocs_link").find('span').empty().html(response.data.numdocs+' files');
                    init_shipdocview();
                } else {
                    show_error(response);
                }
            },'json');
        }
    });
    // View doc
    $(".shipdocviewdoc").unbind('click').click(function (){
        var lnkurl = $(this).data('link');
        var srcname = $(this).data('source');
        openai(lnkurl, srcname);
    });
}

function init_shipdocupload() {
    var upload_templ= '<div class="qq-uploader"><div class="shipdocupload qq-upload-button"><span><em>+ add file</em></span></div>' +
        '<ul class="qq-upload-list"></ul>' +
        '<ul class="qq-upload-drop-area"></ul>' +
        '<div class="clear"></div></div>';

    var uploader = new qq.FileUploader({
        element: document.getElementById('shipdocviewadd'),
        action: '/utils/save_shipdoc',
        uploadButtonText: '',
        multiple: true,
        debug: false,
        template: upload_templ,
        // allowedExtensions: ['pdf','PDF', 'doc', 'DOC', 'docx','DOCX',''],
        onComplete: function(id, fileName, responseJSON){
            if (responseJSON.success==true) {
                $(".qq-upload-list").hide();
                var url='/leadordernew/saveshipdocload';
                var params=new Array();
                params.push({name: 'ordersession', value: $("input#ordersession").val()});
                params.push({name: 'doclink', value: responseJSON.filename});
                params.push({name: 'docsource', value: responseJSON.srcname});
                // params.push({name: 'filetype', value: responseJSON.filetype});
                // params.push({name: 'shipdoc', value: shipdoc})
                $.post(url, params, function (response) {
                    if (response.errors=='') {
                        $(".shipdocviewarea").empty().html(response.data.content);
                        $(".shipdocviewtitle").empty().html(response.data.numdocs+' ship docs');
                        $(".shipdocs_link").find('span').empty().html(response.data.numdocs+' files');
                        init_shipdocview();
                    } else {
                        show_error(response);
                    }
                },'json');
            } else {
                alert(responseJSON.error);
                $("div#loader").hide();
                $("div.qq-upload-button").css('visibility','visible');
            }
        }
    });
}

function init_payment_manage() {
}

function init_rushpast() {
    // Edit Rush date in past
    // $("#rushpast").datepicker({
    //     autoclose: true,
    //     todayHighlight: true
    // }).on('changeDate', function (e) {
    //     var newdate = e.format(0, "yyyy-mm-dd");
    //     var params = new Array();
    //     params.push({name: 'newval', value: newdate});
    //     params.push({name: 'ordersession', value: $("input#ordersession").val()});
    //     var url = "/leadorder/change_leadorder_rushpast";
    //     $("#loader").show();
    //     $.post(url, params, function (response) {
    //         if (response.errors == '') {
    //             // $("div.orderdatechange").empty().html(response.data.order_dateview);
    //             $("input#loctimeout").val(response.data.loctime);
    //             // Change rush options
    //             $("div#rushdatalistarea").empty().html(response.data.rushview);
    //             if (parseInt(response.data.cntshipadrr) === 1) {
    //                 $("div.ship_tax_container2[data-shipadr='" + response.data.shipaddress + "']").empty().html(response.data.shipcost);
    //             } else {
    //                 $("div.multishipadresslist").empty().html(response.data.shipcost);
    //             }
    //             $("div.shippingdatesarea").empty().html(response.data.shipdates_content);
    //             init_onlineleadorder_edit();
    //             init_rushpast();
    //             $("#loader").hide();
    //         } else {
    //             $("#loader").hide();
    //             show_error(response);
    //         }
    //     }, 'json');
    // });
    // $("#arrivedatepast").datepicker({
    //     autoclose: true,
    //     todayHighlight: true
    // }).on('changeDate', function (e) {
    //     var newdate = e.format(0, "yyyy-mm-dd");
    //     var params = new Array();
    //     params.push({name: 'newval', value: newdate});
    //     params.push({name: 'ordersession', value: $("input#ordersession").val()});
    //     var url = "/leadorder/change_leadorder_arrivepast";
    //     $("#loader").show();
    //     $.post(url, params, function (response) {
    //         if (response.errors == '') {
    //             $("input#loctimeout").val(response.data.loctime);
    //             // Change rush options
    //             $("div.shippingdatesarea").empty().html(response.data.shipdates_content);
    //             init_onlineleadorder_edit();
    //             init_rushpast();
    //             $("#loader").hide();
    //         } else {
    //             $("#loader").hide();
    //             show_error(response);
    //         }
    //     }, 'json');
    // });
}

function update_locperiod(response) {
    if ($("input#loctimeout").length > 0) {
        $("input#loctimeout").val(response.data.loctime);
    }
}

function copyOrderToClipboard(element) {
    $(element).show();
    $(element).focus();
    $(element).select();
    try {
        var successful = document.execCommand('copy');
        var msg = successful ? 'successful' : 'unsuccessful';
        console.log('Msg '+msg);
    } catch (err) {
        console.log('Oops, unable to copy');
    }
    $(element).hide();
}

function copyOrderInputToClipboard(element) {
    $(element).focus();
    $(element).select();
    try {
        var successful = document.execCommand('copy');
        var msg = successful ? 'successful' : 'unsuccessful';
        console.log('Msg '+msg);
    } catch (err) {
        console.log('Oops, unable to copy');
    }
}

function save_leadorderdata() {
    var url="/leadordernew/leadorder_save";
    var callpage=$("input#currentpage").val();
    var orderbrand = $("#leadorderbrand").val();
    $("#loader").show();
    // Get Lock ID
    var params=new Array();
    if ($("input#locrecid").length>0) {
        // Clean locked record
        params.push({name: 'locrecid', value: $("input#locrecid").val()});
    }
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    params.push({name: 'callpage', value: callpage});
    params.push({name: 'brand', value: orderbrand});
    $.post(url,params,function(response){
        if (response.errors=='') {
            updorders = 1;
            clearTimeout(timerId);
            // Current page
            $("#modalLeadOrder").find('div.modal-body').empty().html(response.data.content);
            $("#modalLeadOrder").modal({backdrop: 'static', keyboard: false, show: true});
            $("#loader").hide();
            if (parseInt(response.data.newplaceorder)==1) {
                $("#flash").css('width','975');
                if (parseInt(response.data.finerror)==0) {
                    $("#flash").css('background-color','#2b34d1');
                } else {
                    $("#flash").css('background-color','#ff0000');
                }
                $.flash(response.data.popupmsg,7000);
            }
            if (callpage=='newquoteorder') {
                // Close window
                window.close();
            } else {
                // navigation_init();
                // $("#modalLeadOrder").modal('hide');
                var newurl="/leadordernew/leadorder_change_new";
                var newparams = new Array();
                newparams.push({name: 'order', value: response.data.order});
                newparams.push({name: 'page', value: callpage});
                newparams.push({name: 'edit', value: 0});
                newparams.push({name: 'brand', value: orderbrand});
                $.post(newurl, newparams, function(newresponse){
                    if (newresponse.errors=='') {
                        $("#modalLeadOrder").find('div.modal-body').empty().html(newresponse.data.content);
                        navigation_init();
                    } else {
                        show_error(newresponse);
                    }
                },'json');
            }
        } else {
            $("#loader").hide();
            show_error(response);
        }
    },'json');
}

function edit_currentorder() {
    var params=new Array();
    params.push({name: 'ordersession', value: $("input#ordersession").val()});
    params.push({name: 'order', value: $("input#leadorderdataid").val()});
    params.push({name: 'page', value: $("input#currentpage").val()});
    params.push({name: 'edit', value: 1});
    var url="/leadordernew/leadorder_change_new";
    $("#loader").show();
    $.post(url,params, function(response){
        if (response.errors=='') {
            $("#modalLeadOrder").find('div.modal-body').empty().html(response.data.content);
            $("#loader").hide();
            clearTimeout(timerId);
            init_onlineleadorder_edit();
            init_rushpast();
            if (parseInt($("#ordermapuse").val())==1) {
                // Init billing autofill
                if ($("#billorder_line1").length > 0) {
                    initBillOrderAutocomplete();
                }
                // Init simple Shipping address
                if ($("#shiporder_line1").length > 0) {
                    initShipOrderAutocomplete();
                }
            }
            if ($(".shiptax_body").find(".icon_file").length > 0) {
                var shipadr = $(".icon_file").data('address');
                init_taxdoc_upload(shipadr);
            }
        } else {
            $("#loader").hide();
            show_error(response);
        }
    },'json');
}

function create_editorder_timer() {
    if (parseInt($("input#leadorderdataid").val())>0) {
        $(".timeroutarea").show();
        clearTimeout(timerId);
        timerId = setTimeout('timershow()', 1000);
    }
}
function timershow() {
    if ($("input#loctimeout").length>0) {
        var today = new Date();
        var timeend=$("input#loctimeout").val();
        today = Math.floor((timeend-today)/1000);
        if (today<=0) {
            clearTimeout(timerId);
            $("#artNextModal").modal('hide');
            // $("#modalLeadOrder").modal("hide");
            var order=$("input#leadorderdataid").val();
            var locrecid=$("input#locrecid").val();
            var url="/leadordernew/leadorder_change_new";
            var params=new Array();
            params.push({name: 'order', value: order});
            params.push({name: 'locrecid', value: locrecid});
            params.push({name: 'edit', value: 0});
            $.post(url, params, function(response){
                if (response.errors=='') {
                    $("#modalLeadOrder").find('div.modal-body').empty().html(response.data.content);
                    navigation_init();
                    alert('Your Edit Time has expired prior to saving.  Please re-do any work you meant to do.');
                    console.log('Restore content');
                    // return true;
                } else {
                    show_error(response);
                }
            },'json');
        }
        if (today==15) {
            // Call colorbox
            var params = new Array();
            params.push({name: 'ordersession', value: $("input#ordersession").val()});
            var url='/leadordernew/extend_edittime';
            $.post(url, params, function (response) {
                if (response.errors=='') {
                    // clearTimeout(timerId);
                    $("#artNextModal").modal('hide');
                    $("#artNextModal").find('div.modal-dialog').css('width','440px');
                    $("#artNextModal").find('.modal-title').empty().html('Extend Edit Time');
                    $("#artNextModal").find('div.modal-body').empty().html(response.data.content);
                    $("#artNextModal").modal({backdrop: 'static', keyboard: false, show: true});
                    $("#artNextModal").on('hidden.bs.modal', function (e) {
                        $(document.body).addClass('modal-open');
                        // create_editorder_timer();
                    })
                    init_extendtime();
                } else {
                    show_error(response);
                }
            },'json')
        }
        var tsec=today%60; today=Math.floor(today/60); if(tsec<10)tsec='0'+tsec;
        var tmin=today%60; today=Math.floor(today/60); if(tmin<10)tmin='0'+tmin;
        var timestr=tmin+":"+tsec;
        $("div.timeroutarea").empty().html(timestr);
        clearTimeout(timerId);
        timerId = setTimeout('timershow()', 1000);
    } else {
        clearTimeout(timerId);
    }
}

function init_extendtime() {
    $("div.extendtime_button").unbind('click').click(function(){
        var url="/leadordernew/extendtime_order";
        $.post(url, {ordersession: $("input#ordersession").val()}, function(response){
            if (response.errors=='') {
                $("#artNextModal").modal('hide');
                $("input#loctimeout").val(response.data.loctime);
                init_onlineleadorder_edit();
            } else {
                show_error(response);
            }
        },'json');
    })
}

function show_shipping_changes(response) {
    $("input[data-fld='rush_price']").val(response.data.rush_price);
    if (parseInt(response.data.cntship)==1) {
        if (parseInt(response.data.viewrates)==1){
            $("#shipaddrescostarea").empty().html(response.data.shiprates);
        }
        $(".groupdates_box[data-fld='shipdate']").empty().html(response.data.adrshipdate);
        $(".groupdates_box[data-fld='arrive_date']").empty().html(response.data.adrarrivdate);
        $(".groupdates_box[data-fld='event_date']").empty().html(response.data.adreventdate);
    } else {
        // Multiship
    }
    // Balance Due
    $(".balancedueblock").empty().html(response.data.total_due);
    // Order Total
    $(".ordtotal_price").empty().html(response.data.order_revenue);
    // Profit
    $("#ordertotalprofit").empty().html(response.data.profit_content);
    if (parseInt(response.data.shipadmin)==1) {
        $("input#shipdate").val(response.data.ordshipdate);
        $("input#arrive_date").val(response.data.ordarrivdate);
    } else {
        $(".ord_datebox[data-fld='out_shipdate']").empty().html(response.data.ordshipdate);
        $(".ord_datebox[data-fld='out_arrivedate']").empty().html(response.data.ordarrivdate);
    }
}

function show_shippingaddress_changes(response) {
    // Balance due
    $(".balancedueblock").empty().html(response.data.total_due);
    // Order Total
    $(".ordtotal_price").empty().html(response.data.order_revenue);
    // Item Subtotal
    $(".itemsubtotal_price").empty().html(response.data.item_subtotal);
    // Profit
    $("#ordertotalprofit").empty().html(response.data.profit_content);
    if (parseInt(response.data.statenew)==1) {
        $("div[data-content='shipstateshow'][data-address='"+response.data.shipaddress+"']").empty().html(response.data.stateview);
    }
    if (parseInt(response.data.statenew)==2) {
        $("select[data-address='"+response.data.shipaddress+"'][data-fld='state_id']").val(response.data.state_id);
    }
    if (parseInt(response.data.taxnew)==1) {
        $("#shiptaxarea").empty().html(response.data.taxview);
        if ($(".shiptax_body").find(".icon_file").length > 0) {
            init_taxdoc_upload(response.data.shipaddress);
        }
    }
    $("input[data-address='"+response.data.shipaddress+"'][data-fld='shipping']").val(response.data.shipping);
    $("input[data-fld='rush_price']").val(response.data.rush_price);
    $("input[data-address='"+response.data.shipaddress+"'][data-fld='sales_tax']").val(response.data.tax);
    if (parseInt(response.data.city_refresh)==1) {
        $("input.inpt_addressarea[data-address='"+response.data.shipaddress+"'][data-fld='city']").val(response.data.city);
    }
    if (parseInt(response.data.cntshipadrr)==1) {
        // Update address dates
        $(".groupdates_box[data-fld='shipdate']").empty().html(response.data.adrshipdate);
        $(".groupdates_box[data-fld='arrive_date']").empty().html(response.data.adrarrivdate);
    }
    if (parseInt(response.data.shipadmin)==1) {
        $("input#shipdate").val(response.data.ordshipdate);
        $("input#arrive_date").val(response.data.ordarrivdate);
    } else {
        $(".ord_datebox[data-fld='out_shipdate']").empty().html(response.data.ordshipdate);
        $(".ord_datebox[data-fld='out_arrivedate']").empty().html(response.data.ordarrivdate);
    }
    if (parseInt(response.data.viewrates)==1) {
        $("#shipaddrescostarea").empty().html(response.data.shiprates);
    }
}

function init_taxdoc_upload(shipaddress) {
    //  style="clear: both; float: left; padding-left: 10px; padding-top: 8px;"
    var temp= '<div class="qq-uploader"><div class="custom_upload qq-upload-button"><span>'+
        '<i class="fa fa-file-text" aria-hidden="true"></i></span></div>' +
        '<ul class="qq-upload-list"></ul>' +
        '<ul class="qq-upload-drop-area"></ul>'+
        '<div class="clear"></div></div>';

    var uplbtn = 'file-uploader_'+shipaddress;

    var uploader = new qq.FileUploader({
        element: document.getElementById(uplbtn),
        allowedExtensions: ['pdf', 'eps','doc', 'docx'],
        action: '/utils/redrawattach',
        template: temp,
        multiple: false,
        debug: true,
        onComplete: function(id, fileName, responseJSON){
            if (responseJSON.success) {
                console.log('Src File '+responseJSON.source);
                var url="/leadordernew/taxexcptdocsave";
                $("ul.qq-upload-list").css('display','none');
                var params = new Array();
                params.push({name: 'shipadr', value: shipaddress});
                params.push({name: 'newdoc', value: responseJSON.filename});
                params.push({name: 'srcname', value: responseJSON.source});
                params.push({name: 'ordersession', value: $("input#ordersession").val()});
                $.post(url, params, function(response){
                    if (response.errors=='') {
                        // Change
                        $("span.icon_file[data-address='"+shipaddress+"']").addClass('notempty')
                    } else {
                        show_error(response);
                    }
                }, 'json');
            }
        }
    });
}

function init_multiaddress_ship() {
    $("#modalMultishipOrder").find('button.close').unbind('click').click(function () {
        $("#modalMultishipOrder").find('div.modal-body').empty();
        $("#modalMultishipOrder").modal('hide');
        init_onlineleadorder_edit();
    });
    $("input.eventdatevalue").datepicker({
        autoclose: true,
        todayHighlight: true
    });
    $("input.salesarrivedate").datepicker({
        autoclose: true,
        todayHighlight: true
    });
    $("input.eventdatevalue").unbind('change').change(function(){
        var params=new Array();
        params.push({name: 'entity', value:'shipping'});
        params.push({name: 'fldname', value: 'event_date'});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/change_multishiporder_item";
        $.post(url, params, function(response){
            if (response.errors=='') {
                // $("div#multishiptotals").empty().html(response.data.total_view);
                $(".groupdates_box[data-fld='event_date']").empty().html(response.data.event_date);
                // Save button
                show_multishipsave(response);
                update_locperiod(response);
                // init_onlineleadorder_edit();
                init_multiaddress_ship();
            } else {
                show_error(response);
            }
        },'json');
    });
    $("select.multishipaddresrushlist").unbind('change').change(function(){
        var params=new Array();
        params.push({name: 'entity', value:'shipping'});
        params.push({name: 'fldname', value: 'rush_idx'});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/change_multishiporder_item";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                $("#multishipadressarea").empty().html(response.data.shipcontent);
                // $("div#multishiptotals").empty().html(response.data.total_view);
                $("input.shiprushcost").val(response.data.rush_price);
                $("#loader").hide();
                show_multishipsave(response);
                update_locperiod(response);
                // init_onlineleadorder_edit();
                init_multiaddress_ship();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    $("input.shiprushcost").unbind('change').change(function (){
        var params=new Array();
        params.push({name: 'entity', value:'shipping'});
        params.push({name: 'fldname', value: 'rush_price'});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/change_multishiporder_item";
        $.post(url, params, function(response){
            if (response.errors=='') {
                // $("div#multishiptotals").empty().html(response.data.total_view);
                // Save button
                show_multishipsave(response);
                update_locperiod(response);
                // init_onlineleadorder_edit();
                init_multiaddress_ship();
            } else {
                show_error(response);
            }
        },'json');
    });
    $("input.shipaddrqty").unbind('change').change(function(){
        var shipadr=$(this).data('address');
        var params=new Array();
        params.push({name: 'shipadr', value: shipadr});
        params.push({name: 'fldname', value: $(this).data('fldname')});
        params.push({name: 'newval', value: $(this).val()})
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/change_multiship_adrress";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                show_multiship_change(response, shipadr);
                show_multishipsave(response);
                show_addnewaddress(response);
                update_locperiod(response);
                // init_onlineleadorder_edit();
                init_multiaddress_ship();
                $("#loader").hide();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    $("input.shipblindinpt").unbind('change').change(function (){
        var newval = 0;
        if ($(this).prop('checked')==true) {
            newval = 1;
        }
        var shipadr=$(this).data('address');
        var params=new Array();
        params.push({name: 'shipadr', value: shipadr});
        params.push({name: 'fldname', value: $(this).data('fldname')});
        params.push({name: 'newval', value: newval})
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/change_multiship_adrress";
        $.post(url, params, function (response){
            if (response.errors=='') {
            } else {
                show_error(response);
            }
        },'json');
    });
    $("select.shipaddressdat").unbind('change').change(function (){
        var shipadr=$(this).data('address');
        var params=new Array();
        params.push({name: 'shipadr', value: shipadr});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()})
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/change_multiship_adrress";
        $("#loader").show();
        $.post(url, params, function (response) {
            if (response.errors=='') {
                show_multiship_change(response, shipadr);
                show_multishipsave(response);
                show_addnewaddress(response);
                update_locperiod(response);
                // init_onlineleadorder_edit();
                init_multiaddress_ship();
                $("#loader").hide();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    $("input.inpt_addressarea").unbind('change').change(function (){
        var shipadr=$(this).data('address');
        var params=new Array();
        params.push({name: 'shipadr', value: shipadr});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()})
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/change_multiship_adrress";
        $("#loader").show();
        $.post(url, params, function (response){
            if (response.errors=='') {
                show_multiship_change(response, shipadr);
                show_multishipsave(response);
                show_addnewaddress(response);
                update_locperiod(response);
                init_multiaddress_ship();
                $("#loader").hide();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    $(".shipstateselect").unbind('change').change(function (){
        var shipadr=$(this).data('address');
        var params=new Array();
        params.push({name: 'shipadr', value: shipadr});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()})
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/change_multiship_adrress";
        $("#loader").show();
        $.post(url, params, function (response){
            if (response.errors=='') {
                show_multiship_change(response, shipadr);
                show_multishipsave(response);
                show_addnewaddress(response);
                update_locperiod(response);
                init_multiaddress_ship();
                $("#loader").hide();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    $(".shipaddresratelist").unbind('change').change(function (){
        var shipadr=$(this).data('address');
        var params=new Array();
        params.push({name: 'shipadr', value: shipadr});
        params.push({name: 'fldname', value: $(this).data('fld')});
        params.push({name: 'newval', value: $(this).val()})
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/change_multiship_adrress";
        $("#loader").show();
        $.post(url, params, function (response){
            if (response.errors=='') {
                show_multiship_change(response, shipadr);
                show_multishipsave(response);
                show_addnewaddress(response);
                update_locperiod(response);
                init_multiaddress_ship();
                $("#loader").hide();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    $("input.excepttax").unbind('change').change(function() {
        var newval = 0;
        if ($(this).prop('checked') == true) {
            newval = 1;
        }
        var shipadr=$(this).data('address');
        var params = new Array();
        params.push({name: 'shipadr', value: shipadr});
        params.push({name: 'fldname', value: 'tax_exempt'});
        params.push({name: 'newval', value: newval});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'shipsession', value: $("input#shipsession").val()});
        var url = "/leadordernew/change_multiship_adrress";
        $("#loader").show();
        $.post(url, params, function (response) {
            if (response.errors=='') {
                show_multiship_change(response, shipadr);
                show_multishipsave(response);
                show_addnewaddress(response);
                update_locperiod(response);
                init_multiaddress_ship();
                $("#loader").hide();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        }, 'json');
    });
    $("select.taxexcept_select").unbind('change').change(function(){
        var shipadr=$(this).data('address');
        var params=new Array();
        params.push({name: 'shipadr', value: shipadr});
        params.push({name: 'fldname', value: 'tax_reason'});
        params.push({name: 'newval', value: $(this).val()});
        params.push({name: 'ordersession', value: $("input#ordersession").val()});
        params.push({name: 'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/change_multiship_adrress";
        $("#loader").show();
        $.post(url, params, function(response){
            if (response.errors=='') {
                show_multiship_change(response, shipadr);
                show_multishipsave(response);
                show_addnewaddress(response);
                update_locperiod(response);
                init_multiaddress_ship();
                $("#loader").hide();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    // Add new Address
    $("div.multishipadressadd").unbind('click').click(function(){
        var params=new Array();
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        var url="/leadordernew/multiship_addaddress";
        $("#loader").show();
        $.post(url,params,function(response){
            if (response.errors=='') {
                $("#multishipadressarea").empty().html(response.data.shipcontent);
                $("#multishiptotals").empty().html(response.data.total_view);
                $("div.numaddress").empty().html(response.data.numaddress)
                new SimpleBar(document.getElementById('multishipadressarea'), {autoHide: false});
                show_multishipsave(response);
                show_addnewaddress(response);
                $("#loader").hide();
                update_locperiod(response);
                init_multiaddress_ship();
                if (parseInt($("#ordermapuse").val())==1) {
                    initMapMultiship();
                }
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });
    $("div.shipadrtrash").unbind('click').click(function(response){
        // Check # of addresses
        var adrcnt = $("input.shipaddrqty").length;
        if (adrcnt > 1) {
            if (confirm('Delete Shipping Address?')==true) {
                var params=new Array();
                params.push({name: 'shipadr', value:$(this).data('address')});
                params.push({name:'ordersession', value: $("input#ordersession").val()});
                params.push({name:'shipsession', value: $("input#shipsession").val()});
                var url="/leadordernew/remove_multiship_address";
                $("#loader").show();
                $.post(url, params, function(response){
                    if (response.errors=='') {
                        $("#multishipadressarea").empty().html(response.data.shipcontent);
                        new SimpleBar(document.getElementById('multishipadressarea'), {autoHide: false});
                        $("#multishiptotals").empty().html(response.data.total_view);
                        $("div.numaddress").empty().html(response.data.numaddress)
                        show_multishipsave(response);
                        show_addnewaddress(response);
                        update_locperiod(response);
                        init_multiaddress_ship();
                        $("#loader").hide();
                    } else {
                        $("#loader").hide();
                        show_error(response);
                    }
                },'json');
            }
        }
    });
    // Save Shipping
    $("div.manageship.save").unbind('click').click(function(){
        var url="/leadordernew/multiship_save";
        var params=new Array();
        params.push({name:'ordersession', value: $("input#ordersession").val()});
        params.push({name:'shipsession', value: $("input#shipsession").val()});
        $("#loader").show();
        $.post(url,params, function(response){
            if (response.errors=='') {
                $("#modalMultishipOrder").modal('hide');
                // Show new content
                $(".shiptax_body").empty().html(response.data.content);
                $(".ordtotal_price").empty().html(response.data.order_revenue);
                $(".itemsubtotal_price").empty().html(response.data.item_subtotal);
                $(".balancedueblock").empty().html(response.data.total_due);
                $("#ordertotalprofit").empty().html(response.data.profitview);
                $("#trackcodesarea").empty().html(response.data.tracking);
                // ship date
                if (parseInt(response.data.shipadmin)==1) {
                    $("#arrive_date").val(response.data.arrivedate);
                    $("#shipdate").val(response.data.shipdata);
                } else {
                    $(".ord_datebox[data-fld='out_shipdate']").empty().html(response.data.shipdata);
                    $(".ord_datebox[data-fld='out_arrivedate']").empty().html(response.data.arrivedate);
                }
                // dates
                if (parseInt(response.data.cntshipaddr)==1) {
                    $(".groupdates_box[data-fld='shipdate']").empty().html(response.data.shipdateaddr);
                    $(".groupdates_box[data-fld='arrive_date']").empty().html(response.data.arrivdateaddr);
                    // $(".groupdates_box[data-fld='shipdate']").empty().html(response.data.shipdateaddr);
                    $("input[data-fld='shipping']").val(response.data.shipping);
                    if (parseInt(response.data.shiprebuild)==1) {
                        $("#shipaddresrusharea").empty().html(response.data.rushview);
                        $("input[data-fld='rush_price']").val(response.data.rush_price);
                    }
                }
                init_onlineleadorder_edit();
                update_locperiod(response);
                $("#loader").hide();
                // init_rushpast();
            } else {
                $("#loader").hide();
                show_error(response);
            }
        },'json');
    });

}

function show_multiship_change(response, shipadr) {
    $("div#multishiptotals").empty().html(response.data.total_view);
    $("div.multishippopuparea").find("input.shiptaxvalueinpt[data-fld='shipping'][data-address='"+shipadr+"']").val(response.data.shiprate);
    $("div.multishippopuparea").find("input.shiptaxvalueinpt[data-fld='sales_tax'][data-address='"+shipadr+"']").val(response.data.sales_tax);
    $("div.multishippopuparea").find("input.salesarrivedate[data-address='"+shipadr+"']").val(response.data.arrivedate);
    if (parseInt(response.data.statereview)==1) {
        // Change list of states
        $(".multishippopuparea").find("div[data-content='shipstateshow'][data-address='"+shipadr+"']").empty().html(response.data.stateview);
    }
    if (parseInt(response.data.is_calc)===1) {
        // $("div.multishippopuparea").find("div.ship_tax_container2[data-shipadr='"+shipadr+"']").empty().html(response.data.cost_view);
        $("div.multishippopuparea").find("div.shipaddrescostarea[data-address='"+shipadr+"']").empty().html(response.data.cost_view);
    }
    if (parseInt(response.data.taxdata)===1) {
        // $("div.multishippopuparea").find("div.ship_tax_cont_bl3[data-shipadr='"+shipadr+"']").empty().html(response.data.taxview);
        $(".multishippopuparea").find("div.shipaddrestaxarea[data-address='"+shipadr+"']").empty().html(response.data.taxview);
    }
    $("div.multishippopuparea").find("input.inptaddress_city[data-address='"+shipadr+"']").val(response.data.city);
    $("div.multishippopuparea").find("select.shipstateselect[data-address='"+shipadr+"']").val(response.data.state_id);
    $("div.multishippopuparea").find("div.groupdates_box[data-fld='arrive_date'][data-address='"+shipadr+"']").empty().html(response.data.adresarrive);
}
function show_multishipsave(response) {
    if (parseInt(response.data.save_view) === 1) {
        $("div.manageship.save").show();
    } else {
        $("div.manageship.save").hide();
    }
}

function show_addnewaddress(response) {
    if (parseInt(response.data.viewadd) === 1) {
        $("div.multishipadressadd").show();
    } else {
        $("div.multishipadressadd").hide();
    }
}
