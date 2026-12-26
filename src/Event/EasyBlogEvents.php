<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Event;

final class EasyBlogEvents
{
    public const string POST_SAVING = 'easy_blog.post.saving';

    public const string POST_SAVED = 'easy_blog.post.saved';

    public const string POST_DELETING = 'easy_blog.post.deleting';

    public const string POST_DELETED = 'easy_blog.post.deleted';

    public const string CATEGORY_SAVING = 'easy_blog.category.saving';

    public const string CATEGORY_SAVED = 'easy_blog.category.saved';

    public const string CATEGORY_DELETING = 'easy_blog.category.deleting';

    public const string CATEGORY_DELETED = 'easy_blog.category.deleted';

    public const string FAQ_SAVING = 'easy_blog.faq.saving';

    public const string FAQ_SAVED = 'easy_blog.faq.saved';

    public const string FAQ_DELETING = 'easy_blog.faq.deleting';

    public const string FAQ_DELETED = 'easy_blog.faq.deleted';
}
