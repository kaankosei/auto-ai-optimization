jQuery(document).ready(function($) {

    // Tabs logic
    $('.tab-link').on('click', function(e) {
        e.preventDefault();
        $('.tab-link').removeClass('active');
        $('.tab-content').removeClass('active');
        $(this).addClass('active');
        $('#' + $(this).data('target')).addClass('active');
        $('#preview-wrapper').hide();
    });

    // Handle llms.txt Preview
    $('#auto-ai-opt-preview-btn').on('click', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var originalText = $btn.text();
        
        $btn.text('Generating...').prop('disabled', true);
        
        $.ajax({
            url: autoAiOptAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'auto_ai_opt_preview',
                nonce: autoAiOptAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    $('#preview-wrapper').slideDown();
                    $('#auto-ai-opt-preview-output').val(response.data.output);
                } else {
                    alert('Error generating preview: ' + (response.data || 'Unknown error'));
                }
            },
            error: function() {
                alert('AJAX request failed.');
            },
            complete: function() {
                $btn.text(originalText).prop('disabled', false);
            }
        });
    });

    // Handle MD Debug Preview
    $('#auto-ai-opt-debug-btn').on('click', function(e) {
        e.preventDefault();
        var postId = $('#debug-post-id').val();
        if(!postId) {
            alert('Please enter a valid Post ID');
            return;
        }

        var $btn = $(this);
        var originalText = $btn.text();
        
        $btn.text('...').prop('disabled', true);
        
        $.ajax({
            url: autoAiOptAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'auto_ai_opt_debug_md',
                nonce: autoAiOptAdmin.nonce,
                post_id: postId
            },
            success: function(response) {
                if (response.success) {
                    $('#preview-wrapper').slideDown();
                    $('#auto-ai-opt-preview-output').val(response.data.output);
                } else {
                    alert('Error: ' + (response.data || 'Unknown error'));
                }
            },
            error: function() {
                alert('AJAX request failed.');
            },
            complete: function() {
                $btn.text(originalText).prop('disabled', false);
            }
        });
    });

    // Handle Flush Cache
    $('#auto-ai-opt-flush-btn').on('click', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var originalText = $btn.text();
        
        $btn.text('Flushing...').prop('disabled', true);
        
        $.ajax({
            url: autoAiOptAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'auto_ai_opt_flush_cache',
                nonce: autoAiOptAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    $btn.text('Flushed!');
                    setTimeout(function() {
                        $btn.text(originalText);
                    }, 2000);
                } else {
                    alert('Error flushing cache.');
                    $btn.text(originalText);
                }
            },
            error: function() {
                alert('AJAX request failed.');
                $btn.text(originalText);
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    });
});
