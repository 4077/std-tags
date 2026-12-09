// head {
var __nodeId__ = "std_tags__main";
var __nodeNs__ = "std_tags";
// }

(function (__nodeNs__, __nodeId__) {
    $.widget(__nodeNs__ + "." + __nodeId__, $.ewma.node, {
        options: {},

        __create: function () {
            var w = this;
            var o = w.options;
            var $w = w.element;

            w.bind();
        },

        bind: function () {
            var w = this;
            var o = w.options;
            var $w = w.element;

            var $attachPanel = $("." + __nodeId__ + "__attach_panel[instance='" + o.viewInstance + "']");
            var $allAttachPanels = $("." + __nodeId__ + "__attach_panel");

            var attachPanelLoaded = false;

            $w.click(function (e) {
                $allAttachPanels.hide();

                if (!attachPanelLoaded) {
                    w.r('openAttachPanel');

                    attachPanelLoaded = true;
                    $attachPanel.show();
                } else {
                    $attachPanel.show();
                }

                $attachPanel.appendTo("body").css({
                    position: 'absolute',
                    left:     e.clientX,
                    top:      e.clientY
                });

                e.stopPropagation();
            });

            $(window).rebind("click." + o.viewInstance, function () {
                $attachPanel.hide();
            });
        }
    });
})(__nodeNs__, __nodeId__);
