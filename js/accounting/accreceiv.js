function init_accounts_receivable() {
    init_accreceive_totals();
    init_accreceive_details();
    $(".accreceiv-period-select").unbind('change').change(function(){
         init_accreceive_totals();
         init_accreceive_details();
    });
    $(".accreceiv-sort-select").unbind('change').change(function(){
        init_accreceive_details();
    });
    // Change Brand
    $("#accreceivebrandmenu").find("div.brandchoseval").unbind('click').click(function(){
        var brand = $(this).data('brand');
        $("#accreceivebrand").val(brand);
        $("#accreceivebrandmenu").find("div.brandchoseval").each(function(){
            var curbrand=$(this).data('brand');
            if (curbrand==brand) {
                $(this).empty().html('<i class="fa fa-check-square-o" aria-hidden="true"></i>').addClass('active');
                $("#accreceivebrandmenu").find("div.brandlabel[data-brand='"+curbrand+"']").addClass('active');
            } else {
                $(this).empty().html('<i class="fa fa-square-o" aria-hidden="true"></i>').removeClass('active');
                $("#accreceivebrandmenu").find("div.brandlabel[data-brand='"+curbrand+"']").removeClass('active');
            }
        });
        init_accreceive_totals();
        init_accreceive_details();
    });
}

function init_accreceive_totals() {
    var params = new Array();
    params.push({name: 'brand', value: $("#accreceivebrand").val()});
    params.push({name: 'period', value: $(".accreceiv-period-select").val()});
    // params.push({name: 'ownsort1', value: $("#accreciveownsort").val()});
    // params.push({name: 'ownsort2', value: $("#accreciveownsort2").val()});
    var url = '/accounting/accountreceiv_totals';
    $.post(url, params, function (response) {
        if (response.errors=='') {
            // $(".accreceiv-totals").empty().html(response.data.content);
            $(".accreceiv-totalown").empty().html(response.data.total_owed);
            $(".accreceiv-totalpast").empty().html(response.data.total_past);
            $(".accreceiv-totalrefund").empty().html(response.data.total_refund);
            $(".accreceiv-content-right").empty().html(response.data.totals);
            $(".accreceiv-totalapproved").empty().html(response.data.total_approved);
            $(".accreceiv-totalnotapproved").empty().html(response.data.total_notapproved);
        } else {
            show_error(response);
        }
    },'json');
}

function init_accreceive_details() {
    var params = new Array();
    var maxwidth = parseInt(window.innerWidth);
    params.push({name: 'brand', value: $("#accreceivebrand").val()});
    params.push({name: 'period', value: $(".accreceiv-period-select").val()});
    // params.push({name: 'ownsort1', value: $("#accreciveownsort").val()});
    // params.push({name: 'owndirec', value: $("#accreciveowndir").val()});
    // params.push({name: 'ownsort2', value: $("#accreciveownsort2").val()});
    params.push({name: 'ownsort', value: $("select.accreceiv-sort-select").val()});
    params.push({name: 'refundsort', value: $("#accreceiverefundsort").val()});
    params.push({name: 'refunddirec', value: $("#accreceiverefunddir").val()});
    params.push({name: 'maxwidth', value: maxwidth});
    var url = '/accounting/accountreceiv_details';
    $.post(url, params, function (response) {
        if (response.errors=='') {
            // $(".accreceiv-content-left").find("div.accreceiv-details").empty().html(response.data.owndetails);
            // $(".accreceiv-content-center").find("div.accreceiv-details").empty().html(response.data.refunddetails);
            // $(".accreceiv-details").empty().html(response.data.content);
            var tabsection = $("#accreceivesection").val();
            var taboffset = $("#accreceiveoffset").val();
            if (parseInt(taboffset) > 0) {
                taboffset = parseInt(taboffset) - 178;
                if (taboffset < 0) {
                    taboffset = 0;
                }
            }
            $(".approvedowntablebody").empty().html(response.data.approved_content);
            const approvesect = new SimpleBar(document.getElementById('approvedowntablebody'), { autoHide: false });
            if (tabsection=='approved') {
                approvesect.getScrollElement().scrollTo(0, taboffset);
            }
            $(".notapprovedowntablebody").empty().html(response.data.notapproved_content);
            const notapprovesect = new SimpleBar(document.getElementById('notapprovedowntablebody'), { autoHide: false });
            if (tabsection=='notapproved') {
                notapprovesect.getScrollElement().scrollTo(0, taboffset);
            }
            $(".accreceiv-refunddetails-body").empty().html(response.data.refund_content);
            const refundsect = new SimpleBar(document.getElementById('accreceiv-refunddetails-body'), { autoHide: false });
            if (tabsection=='refund') {
                refundsect.getScrollElement().scrollTo(0, taboffset);
            }
            // Re init offset
            $("#accreceivesection").val('');
            $("#accreceiveoffset").val('');
            leftmenu_alignment();
            init_accreceive_content();
        } else {
            show_error(response);
        }
    },'json');
}

function init_accreceive_content() {
    $(".accreceiv-owndetails-bodyrow").hover(
        function(){
            $(this).addClass("current_row");
        },
        function(){
            $(this).removeClass("current_row");
        }
    );
    $(".accreceiv-refunddetails-bodyrow").hover(
        function(){
            $(this).addClass("current_row");
        },
        function(){
            $(this).removeClass("current_row");
        }
    );

    $(".accreceiv-owndetails-bodyorder").unbind('click').click(function () {
        var order = $(this).data('order');
        var callpage = 'accrecive';
        var brand = $("#accreceivebrand").val();
        var ordertype = $(this).data('ordertype');
        $("#accreceivesection").val(ordertype);
        const element = document.querySelector('.accreceiv-owndetails-bodyorder[data-order="'+order+'"]');
        // Position relative to its offset parent
        const yOffset = element.offsetTop;
        // console.log('Order '+order+' Y Offset '+yOffset);
        $("#accreceiveoffset").val(yOffset);
        // var url="/leadorder/leadorder_change";
        var url="/leadordernew/leadorder_change_new";
        var params = new Array();
        params.push({name: 'order', value: order});
        params.push({name: 'page', value: callpage});
        params.push({name: 'edit', value: 0});
        params.push({name: 'brand', value: brand});
        $.post(url, params, function(response){
            if (response.errors=='') {
                // $("#artModalLabel").empty().html(response.data.header);
                // $("#artModal").find('div.modal-body').empty().html(response.data.content);
                // $("#artModal").find('div.modal-dialog').css('width','1004px');
                // $("#artModal").find('div.modal-footer').html('<input type="hidden" id="root_call_page" value="'+callpage+'"/><input type="hidden" id="root_brand" value="'+brand+'"/>');
                // $("#artModal").modal({backdrop: 'static', keyboard: false, show: true});
                // if (parseInt(order)==0) {
                //     init_onlineleadorder_edit();
                //     if (parseInt($("#ordermapuse").val())==1) {
                //         // Init simple Shipping address
                //         initShipOrderAutocomplete();
                //         if ($("#billorder_line1").length > 0) {
                //             initBillOrderAutocomplete();
                //         }
                //     }
                // } else {
                //     if (parseInt(response.data.cancelorder)===1) {
                //         $("#artModal").find('div.modal-header').addClass('cancelorder');
                //     } else {
                //         $("#artModal").find('div.modal-header').removeClass('cancelorder');
                //     }
                //     navigation_init();
                // }
                // New Order View
                $("#modalLeadOrder").find('div.modal-body').empty().html(response.data.content);
                $("#modalLeadOrder").modal({backdrop: 'static', keyboard: false, show: true});
                if (parseInt(order)==0) {
                    init_onlineleadorder_edit();
                    init_rushpast();
                    if (parseInt($("#ordermapuse").val())==1) {
                        // Init simple Shipping address
                        initShipOrderAutocomplete();
                        if ($("#billorder_line1").length > 0) {
                            initBillOrderAutocomplete();
                        }
                    }
                } else {
                    if (parseInt(response.data.cancelorder)===1) {
                        $("#artModal").find('div.modal-header').addClass('cancelorder');
                    } else {
                        $("#artModal").find('div.modal-header').removeClass('cancelorder');
                    }
                    navigation_init();
                }
                $("#loader").hide();
            } else {
                show_error(response);
            }
        },'json');
    })
    $(".accreceiv-owndetails-bodyordersigma").unbind('click').click(function () {
        var order = $(this).data('order');
        var callpage = 'accrecive';
        var brand = $(this).data('brand');
        var ordertype = $(this).data('ordertype');
        $("#accreceivesection").val(ordertype);
        const element = document.querySelector('.accreceiv-owndetails-bodyordersigma[data-order="'+order+'"]');
        // Position relative to its offset parent
        const yOffset = element.offsetTop;
        // console.log('Order '+order+' Y Offset '+yOffset);
        $("#accreceiveoffset").val(yOffset);
        // var url="/leadorder/leadorder_change";
        var url="/leadordernew/leadorder_change_new";
        var params = new Array();
        params.push({name: 'order', value: order});
        params.push({name: 'page', value: callpage});
        params.push({name: 'edit', value: 0});
        params.push({name: 'brand', value: brand});
        $.post(url, params, function(response){
            if (response.errors=='') {
                // $("#artModalLabel").empty().html(response.data.header);
                // $("#artModal").find('div.modal-body').empty().html(response.data.content);
                // $("#artModal").find('div.modal-dialog').css('width','1004px');
                // $("#artModal").find('div.modal-footer').html('<input type="hidden" id="root_call_page" value="'+callpage+'"/><input type="hidden" id="root_brand" value="'+brand+'"/>');
                // $("#artModal").modal({backdrop: 'static', keyboard: false, show: true});
                // if (parseInt(order)==0) {
                //     init_onlineleadorder_edit();
                //     if (parseInt($("#ordermapuse").val())==1) {
                //         // Init simple Shipping address
                //         initShipOrderAutocomplete();
                //         if ($("#billorder_line1").length > 0) {
                //             initBillOrderAutocomplete();
                //         }
                //     }
                // } else {
                //     if (parseInt(response.data.cancelorder)===1) {
                //         $("#artModal").find('div.modal-header').addClass('cancelorder');
                //     } else {
                //         $("#artModal").find('div.modal-header').removeClass('cancelorder');
                //     }
                //     navigation_init();
                // }
                // New Order View
                $("#modalLeadOrder").find('div.modal-body').empty().html(response.data.content);
                $("#modalLeadOrder").modal({backdrop: 'static', keyboard: false, show: true});
                if (parseInt(order)==0) {
                    init_onlineleadorder_edit();
                    init_rushpast();
                    if (parseInt($("#ordermapuse").val())==1) {
                        // Init simple Shipping address
                        initShipOrderAutocomplete();
                        if ($("#billorder_line1").length > 0) {
                            initBillOrderAutocomplete();
                        }
                    }
                } else {
                    if (parseInt(response.data.cancelorder)===1) {
                        $("#artModal").find('div.modal-header').addClass('cancelorder');
                    } else {
                        $("#artModal").find('div.modal-header').removeClass('cancelorder');
                    }
                    navigation_init();
                }
                $("#loader").hide();
            } else {
                show_error(response);
            }
        },'json');
    })

    $(".accreceiv-refunddetails-bodyorder").unbind('click').click(function () {
        var order = $(this).data('order');
        var callpage = 'accrecive';
        var brand = $("#accreceivebrand").val();
        $("#accreceivesection").val('refund');
        const element = document.querySelector('.accreceiv-refunddetails-bodyorder[data-order="'+order+'"]');
        // Position relative to its offset parent
        const yOffset = element.offsetTop;
        // console.log('Order '+order+' Y Offset '+yOffset);
        $("#accreceiveoffset").val(yOffset);
        // var url="/leadorder/leadorder_change";
        var url="/leadordernew/leadorder_change_new";
        var params = new Array();
        params.push({name: 'order', value: order});
        params.push({name: 'page', value: callpage});
        params.push({name: 'edit', value: 0});
        params.push({name: 'brand', value: brand});
        $.post(url, params, function(response){
            if (response.errors=='') {
                // $("#artModalLabel").empty().html(response.data.header);
                // $("#artModal").find('div.modal-body').empty().html(response.data.content);
                // $("#artModal").find('div.modal-dialog').css('width','1004px');
                // $("#artModal").find('div.modal-footer').html('<input type="hidden" id="root_call_page" value="'+callpage+'"/><input type="hidden" id="root_brand" value="'+brand+'"/>');
                // $("#artModal").modal({backdrop: 'static', keyboard: false, show: true});
                // if (parseInt(order)==0) {
                //     init_onlineleadorder_edit();
                //     if (parseInt($("#ordermapuse").val())==1) {
                //         // Init simple Shipping address
                //         initShipOrderAutocomplete();
                //         if ($("#billorder_line1").length > 0) {
                //             initBillOrderAutocomplete();
                //         }
                //     }
                // } else {
                //     if (parseInt(response.data.cancelorder)===1) {
                //         $("#artModal").find('div.modal-header').addClass('cancelorder');
                //     } else {
                //         $("#artModal").find('div.modal-header').removeClass('cancelorder');
                //     }
                //     navigation_init();
                // }
                // New Order View
                $("#modalLeadOrder").find('div.modal-body').empty().html(response.data.content);
                $("#modalLeadOrder").modal({backdrop: 'static', keyboard: false, show: true});
                if (parseInt(order)==0) {
                    init_onlineleadorder_edit();
                    init_rushpast();
                    if (parseInt($("#ordermapuse").val())==1) {
                        // Init simple Shipping address
                        initShipOrderAutocomplete();
                        if ($("#billorder_line1").length > 0) {
                            initBillOrderAutocomplete();
                        }
                    }
                } else {
                    if (parseInt(response.data.cancelorder)===1) {
                        $("#artModal").find('div.modal-header').addClass('cancelorder');
                    } else {
                        $("#artModal").find('div.modal-header').removeClass('cancelorder');
                    }
                    navigation_init();
                }
                $("#loader").hide();
            } else {
                show_error(response);
            }
        },'json');
    })
    $(".accreceiv-refunddetails-bodyordersigma").unbind('click').click(function () {
        var order = $(this).data('order');
        var callpage = 'accrecive';
        var brand = $(this).data('brand');
        $("#accreceivesection").val('refund');
        const element = document.querySelector('.accreceiv-refunddetails-bodyordersigma[data-order="'+order+'"]');
        // Position relative to its offset parent
        const yOffset = element.offsetTop;
        // console.log('Order '+order+' Y Offset '+yOffset);
        $("#accreceiveoffset").val(yOffset);
        // var url="/leadorder/leadorder_change";
        var url="/leadordernew/leadorder_change_new";
        var params = new Array();
        params.push({name: 'order', value: order});
        params.push({name: 'page', value: callpage});
        params.push({name: 'edit', value: 0});
        params.push({name: 'brand', value: brand});
        $.post(url, params, function(response){
            if (response.errors=='') {
                // $("#artModalLabel").empty().html(response.data.header);
                // $("#artModal").find('div.modal-body').empty().html(response.data.content);
                // $("#artModal").find('div.modal-dialog').css('width','1004px');
                // $("#artModal").find('div.modal-footer').html('<input type="hidden" id="root_call_page" value="'+callpage+'"/><input type="hidden" id="root_brand" value="'+brand+'"/>');
                // $("#artModal").modal({backdrop: 'static', keyboard: false, show: true});
                // if (parseInt(order)==0) {
                //     init_onlineleadorder_edit();
                //     if (parseInt($("#ordermapuse").val())==1) {
                //         // Init simple Shipping address
                //         initShipOrderAutocomplete();
                //         if ($("#billorder_line1").length > 0) {
                //             initBillOrderAutocomplete();
                //         }
                //     }
                // } else {
                //     if (parseInt(response.data.cancelorder)===1) {
                //         $("#artModal").find('div.modal-header').addClass('cancelorder');
                //     } else {
                //         $("#artModal").find('div.modal-header').removeClass('cancelorder');
                //     }
                //     navigation_init();
                // }
                // New Order View
                $("#modalLeadOrder").find('div.modal-body').empty().html(response.data.content);
                $("#modalLeadOrder").modal({backdrop: 'static', keyboard: false, show: true});
                if (parseInt(order)==0) {
                    init_onlineleadorder_edit();
                    init_rushpast();
                    if (parseInt($("#ordermapuse").val())==1) {
                        // Init simple Shipping address
                        initShipOrderAutocomplete();
                        if ($("#billorder_line1").length > 0) {
                            initBillOrderAutocomplete();
                        }
                    }
                } else {
                    if (parseInt(response.data.cancelorder)===1) {
                        $("#artModal").find('div.modal-header').addClass('cancelorder');
                    } else {
                        $("#artModal").find('div.modal-header').removeClass('cancelorder');
                    }
                    navigation_init();
                }
                $("#loader").hide();
            } else {
                show_error(response);
            }
        },'json');
    })
    // Sorting own
    // $(".ownsort").unbind('click').click(function () {
    //     var newsort = $(this).data('sort');
    //     var oldsort = $("#accreciveownsort").val();
    //     var newdir = 'asc';
    //     if (newsort==oldsort) {
    //         var olddir = $("#accreciveowndir").val();
    //         if (olddir=='asc') {
    //             newdir='desc';
    //         }
    //     }
    //     $("#accreciveownsort").val(newsort);
    //     $("#accreciveowndir").val(newdir);
    //     init_accreceive_details();
    // });
    // Sorting refund
    // $(".refundsort").unbind('click').click(function () {
    //     var newsort = $(this).data('sort');
    //     var oldsort = $("#accreceiverefundsort").val();
    //     var newdir = 'asc';
    //     if (newsort==oldsort) {
    //         var olddir = $("#accreceiverefunddir").val();
    //         if (olddir=='asc') {
    //             newdir='desc';
    //         }
    //     }
    //     $("#accreceiverefundsort").val(newsort);
    //     $("#accreceiverefunddir").val(newdir);
    //     init_accreceive_details();
    // })
    // Change Status
    // $("select.debtstatus").unbind('change').change(function (){
    //     var newval = $(this).val();
    //     var order = $(this).data('order');
    //     var params = new Array();
    //     params.push({name: 'order_id', value: order});
    //     params.push({name: 'debt_status', value: newval});
    //     var url = '/accounting/debtstatus';
    //     $.post(url, params, function (response){
    //         if (response.errors=='') {
    //             if (newval=='') {
    //                 $("select.debtstatus[data-order='"+order+"']").removeClass('checked');
    //             } else {
    //                 $("select.debtstatus[data-order='"+order+"']").addClass('checked');
    //             }
    //         } else {
    //             show_error(response);
    //         }
    //     },'json');
    // });
    $(".accreceiv-exportbtn").unbind('click').click(function (){
        var params = new Array();
        params.push({name: 'brand', value: $("#accreceivebrand").val()});
        params.push({name: 'period', value: $(".accreceiv-period-select").val()});
        // params.push({name: 'ownsort1', value: $("#accreciveownsort").val()});
        // params.push({name: 'ownsort2', value: $("#accreciveownsort2").val()});
        params.push({name: 'ownsort', value: $("select.accreceiv-sort-select").val()});
        params.push({name: 'refundsort', value: $("#accreceiverefundsort").val()});
        params.push({name: 'refunddirec', value: $("#accreceiverefunddir").val()});
        params.push({name: 'exporttype', value: 'O'});
        var url = '/accounting/accowed_export';
        $.post(url, params, function (response){
            if (response.errors=='') {
                window.open(response.data.url,'ownexport');
            } else {
                show_error(response);
            }
        },'json');
    });
    $(".totalrefund-exportbtn").unbind('click').click(function () {
        var params = new Array();
        params.push({name: 'brand', value: $("#accreceivebrand").val()});
        params.push({name: 'period', value: $(".accreceiv-period-select").val()});
        // params.push({name: 'ownsort1', value: $("#accreciveownsort").val()});
        // params.push({name: 'ownsort2', value: $("#accreciveownsort2").val()});
        params.push({name: 'ownsort', value: $("select.accreceiv-sort-select").val()});
        params.push({name: 'refundsort', value: $("#accreceiverefundsort").val()});
        params.push({name: 'refunddirec', value: $("#accreceiverefunddir").val()});
        params.push({name: 'exporttype', value: 'R'});
        var url = '/accounting/accowed_export';
        $.post(url, params, function (response) {
            if (response.errors == '') {
                window.open(response.data.url, 'ownexport');
            } else {
                show_error(response);
            }
        }, 'json');
    });
    // // Change Sort fow Owed
    // $(".ownsortselect").unbind('change').change(function (){
    //     var sort = $(this).data('sort');
    //     var newsort = $(this).val();
    //     if (sort=='ownsort1') {
    //         $("#accreciveownsort").val(newsort);
    //     } else if (sort=='ownsort2') {
    //         $("#accreciveownsort2").val(newsort);
    //     }
    //     init_accreceive_details();
    // });
    $(".accreceiv-statusbtn").unbind('click').click(function (){
        var order = $(this).data('order');
        edit_ownstatus(order);
    });
}

function edit_ownstatus(order) {
    var params = new Array();
    params.push({name: 'order', value: order});
    var url = '/accounting/accown_showstatus';
    $.post(url, params, function (response){
        if (response.errors=='') {
            $("#loader").show();
            $("#loaderimg").hide();
            // $(".accreceiv-owndetails-bodystatusedit[data-order='"+order+"']").empty().html(response.data.content);
            // $(".accreceiv-owndetails-bodystatusedit[data-order='"+order+"']").show();
            $(".accreceiv-owndetails-bodystatusedit").empty().html(response.data.content);
            $(".accreceiv-owndetails-bodystatusedit").show();
            init_accstatus_edit(order);
        }
    },'json');
}

function init_accstatus_edit(order) {
    $(".debtstatuscancel").unbind('click').click(function (){
        // $(".accreceiv-owndetails-bodystatusedit[data-order='"+order+"']").empty();
        // $(".accreceiv-owndetails-bodystatusedit[data-order='"+order+"']").hide();
        $(".accreceiv-owndetails-bodystatusedit").empty();
        $(".accreceiv-owndetails-bodystatusedit").hide();
        $("#loaderimg").show();
        $("#loader").hide();
    });
    $(".debtstatussave").unbind('click').click(function (){
        var params = new Array();
        params.push({name: 'order_id', value: order});
        params.push({name: 'debt_status', value: $("input.debtstatusinpt[data-order='"+order+"']").val()});
        var url = '/accounting/debtstatus';
        $.post(url, params, function (response){
            if (response.errors=='') {
                // $(".accreceiv-owndetails-bodystatusedit[data-order='"+order+"']").empty();
                // $(".accreceiv-owndetails-bodystatusedit[data-order='"+order+"']").hide();
                $(".accreceiv-owndetails-bodystatusedit").empty();
                $(".accreceiv-owndetails-bodystatusedit").hide();
                $("#loaderimg").show();
                $("#loader").hide();
                $(".accreceiv-owndetails-bodystatus[data-order='"+order+"']").empty().html(response.data.content);
                init_accreceive_content();
            } else {
                show_error(response);
            }
        },'json');
    });
}