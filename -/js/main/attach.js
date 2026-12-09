// head {
var __nodeId__ = "std_tags__main_attach";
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

            var $tags = $(".tags .tag", $w);

            $tags.click(function (e) {
                w.r('toggle', {
                    tag: $(this).attr("xpack")
                });

                e.stopPropagation();
            });

            var $createButton = $(".create .button", $w);
            var $createInput = $(".create .input input", $w);

            $createButton.click(function (e) {
                $createButton.hide();
                $createInput.parent().show();
                $createInput.focus();

                e.stopPropagation();
            });

            $createInput.click(function (e) {
                e.stopPropagation();
            });

            $createInput.bind("keyup", function (e) {
                if (e.which === 13) {
                    w.r('create', {
                        name: $createInput.val()
                    });
                }
            });

            var $deleteButton = $(".delete_button", $w);

            $deleteButton.click(function (e) {
                w.r('delete', {
                    tag: $(this).closest(".tag").attr("xpack")
                });

                e.stopPropagation();
            });
        }
    });
})(__nodeNs__, __nodeId__);
