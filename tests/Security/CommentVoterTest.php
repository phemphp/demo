<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\{Column, Comment, Project, Task, User};
use App\Security\CommentVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class CommentVoterTest extends TestCase
{
    public function testOnlyTheAuthorDeletesAComment(): void
    {
        $author = new User('author@example.com', 'Author');
        $other = new User('other@example.com', 'Other');
        $comment = $this->comment($author);
        $voter = new CommentVoter();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(new UsernamePasswordToken($author, 'main'), $comment, [CommentVoter::DELETE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(new UsernamePasswordToken($other, 'main'), $comment, [CommentVoter::DELETE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(new NullToken(), $comment, [CommentVoter::DELETE]));
    }

    public function testNobodyDeletesTheCommentOfAUserWhoIsGone(): void
    {
        $voter = new CommentVoter();

        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(new UsernamePasswordToken(new User('other@example.com', 'Other'), 'main'), $this->comment(null), [CommentVoter::DELETE]));
    }

    private function comment(?User $author): Comment
    {
        $task = new Task(new Column(new Project('WEB', 'Website'), 'To do', 0), 'A task');

        return new Comment($task, $author, 'A comment', new \DateTimeImmutable());
    }
}
