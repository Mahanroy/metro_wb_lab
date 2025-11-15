<?php
$title = 'Dashboard | AuthBoard';
ob_start();
?>

<!-- Hero Section -->
<div class="mb-8 md:mb-12 bg-gradient-to-r from-blue-600 to-blue-800 rounded-xl p-6 md:p-8 text-white shadow-lg">
    <div class="max-w-4xl">
        <h2 class="text-2xl md:text-4xl font-bold mb-2">Welcome back, <?= htmlspecialchars($user['name']) ?>! 👋</h2>
        <p class="text-blue-100 mb-6">Manage and share your posts with the community</p>
        
        <div class="flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
            <div>
                <p class="text-sm text-blue-100">Logged in as</p>
                <p class="text-lg font-semibold"><?= htmlspecialchars($user['email']) ?></p>
            </div>
            <button
                class="bg-white text-blue-600 hover:bg-blue-50 font-semibold py-2 px-6 rounded-lg transition shadow-md"
                onclick="window.location.href='/post/create'">
                ✨ Create New Post
            </button>
        </div>
    </div>
</div>

<!-- Posts Section -->
<div class="mb-6">
    <h3 class="text-xl md:text-2xl font-bold text-gray-800 mb-6">Recent Posts</h3>
    
    <?php if (!empty($posts)): ?>
        <div class="grid gap-6 md:gap-8">
            <?php foreach ($posts as $post): ?>
                <article class="post-card bg-white rounded-xl p-6 md:p-8 shadow-md hover:shadow-xl transition-shadow duration-300 border border-gray-100">
                    <!-- Post Header -->
                    <div class="flex items-center justify-between mb-4 pb-4 border-b border-gray-200">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center text-white font-bold text-sm">
                                <?= strtoupper(substr($post['name'], 0, 1)); ?>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($post['name']); ?></p>
                                <p class="text-xs text-gray-500"><?= date('M d, Y \a\t H:i', strtotime($post['created_at'])); ?></p>
                            </div>
                        </div>
                        
                        <!-- Owner Actions -->
                        <?php if ((int)$post['user_id'] === (int)$user['id']): ?>
                            <div class="flex gap-2">
                                <button type="button" 
                                    class="edit-btn p-2 text-gray-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition text-sm md:text-base" 
                                    title="Edit post"
                                    data-post-id="<?= (int)$post['id'] ?>"
                                    data-content="<?= htmlspecialchars($post['content']) ?>">
                                    ✏️
                                </button>
                                <button type="button" 
                                    class="delete-btn p-2 text-gray-500 hover:text-red-600 hover:bg-red-50 rounded-lg transition text-sm md:text-base" 
                                    title="Delete post"
                                    data-post-id="<?= (int)$post['id'] ?>">
                                    🗑️
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Post Content -->
                    <p class="text-gray-700 leading-relaxed mb-4 whitespace-pre-wrap"><?= nl2br(htmlspecialchars($post['content'])); ?></p>

                    <!-- Post Image -->
                    <?php if (!empty($post['image'])): ?>
                        <div class="mb-4 -mx-8 md:-mx-8">
                            <img src="/uploads/<?= htmlspecialchars($post['image']); ?>"
                                alt="Post Image"
                                class="w-full h-auto max-h-96 object-cover rounded-lg">
                        </div>
                    <?php endif; ?>

                    <!-- Post Footer -->
                    <div class="text-xs text-gray-400 pt-4 border-t border-gray-100">
                        Posted <?= date('M d, Y', strtotime($post['created_at'])); ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl p-8 md:p-12 text-center border-2 border-dashed border-gray-300">
            <div class="text-4xl mb-4">📝</div>
            <h4 class="text-lg font-semibold text-gray-800 mb-2">No posts yet</h4>
            <p class="text-gray-600 mb-6">Be the first to share something with the community!</p>
            <button
                class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition"
                onclick="window.location.href='/post/create'">
                Create Your First Post
            </button>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/layout.php';
?>