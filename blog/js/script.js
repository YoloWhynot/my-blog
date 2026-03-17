document.addEventListener('DOMContentLoaded', () => {
    const commentForm = document.getElementById('comment-form');
    const commentList = document.getElementById('comments-list');
    const commentsEmpty = document.getElementById('comments-empty');
    const feedback = document.getElementById('comment-feedback');

    const updateCommentsCount = (value) => {
        const counters = document.querySelectorAll(`[id^="comments-count-"]`);
        counters.forEach((counter) => {
            counter.textContent = value;
        });
    };

    if (commentForm) {
        commentForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            const postId = commentForm.dataset.postId;
            const textarea = commentForm.querySelector('textarea[name="content"]');
            const formData = new FormData(commentForm);
            formData.append('post_id', postId);

            feedback.hidden = true;

            try {
                const response = await fetch(commentForm.getAttribute('action') || 'add_comment.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Не удалось отправить комментарий.');
                }

                if (commentsEmpty) {
                    commentsEmpty.remove();
                }

                if (commentList) {
                    commentList.insertAdjacentHTML('beforeend', `
                        <div class="comment">
                            <div class="comment-head">
                                <strong>${data.comment.name}</strong>
                                <span>${data.comment.date}</span>
                            </div>
                            <p>${data.comment.content}</p>
                            <button class="like-btn like-btn-small" type="button" data-type="comment" data-id="${data.comment.id}" data-liked="false">❤ <span>0</span></button>
                        </div>
                    `);
                }

                updateCommentsCount(data.comments_count);
                textarea.value = '';
                feedback.textContent = data.message;
                feedback.className = 'form-message form-message-success';
                feedback.hidden = false;
            } catch (error) {
                feedback.textContent = error.message;
                feedback.className = 'form-message form-message-error';
                feedback.hidden = false;
            }
        });
    }

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('.like-btn');

        if (!button) {
            return;
        }

        try {
            const response = await fetch('like.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    type: button.dataset.type,
                    id: button.dataset.id
                })
            });
            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Не удалось обновить лайк.');
            }

            const counter = button.querySelector('span');

            if (counter) {
                counter.textContent = data.likes;
            } else {
                button.textContent = `❤ ${data.likes}`;
            }

            button.dataset.liked = data.liked ? 'true' : 'false';
            button.classList.toggle('liked', Boolean(data.liked));
        } catch (error) {
            window.alert(error.message);
        }
    });
});
