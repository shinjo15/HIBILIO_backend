<?php

namespace App\Providers;

use App\Support\LaravelUuidServices;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Src\Account\Application\Service\AccountImageConverterServiceInterface;
use Src\Account\Application\Service\AccountImageUrlServiceInterface;
use Src\Account\Application\Service\AccountRegistrationMailServiceInterface;
use Src\Account\Application\Service\StorageServiceInterface;
use Src\Account\Application\Usecase\Command\ApproveFollowRequest\ApproveFollowRequest;
use Src\Account\Application\Usecase\Command\ApproveFollowRequest\ApproveFollowRequestInterface;
use Src\Account\Application\Usecase\Command\ChangeAccountStatus\ChangeAccountStatus;
use Src\Account\Application\Usecase\Command\ChangeAccountStatus\ChangeAccountStatusInterface;
use Src\Account\Application\Usecase\Command\ChangeAccountUiMode\ChangeAccountUiMode;
use Src\Account\Application\Usecase\Command\ChangeAccountUiMode\ChangeAccountUiModeInterface;
use Src\Account\Application\Usecase\Command\ChangeAccountVisibility\ChangeAccountVisibility;
use Src\Account\Application\Usecase\Command\ChangeAccountVisibility\ChangeAccountVisibilityInterface;
use Src\Account\Application\Usecase\Command\ChangeLikeNotifications\ChangeLikeNotifications;
use Src\Account\Application\Usecase\Command\ChangeLikeNotifications\ChangeLikeNotificationsInterface;
use Src\Account\Application\Usecase\Command\ChangeSupportNotifications\ChangeSupportNotifications;
use Src\Account\Application\Usecase\Command\ChangeSupportNotifications\ChangeSupportNotificationsInterface;
use Src\Account\Application\Usecase\Command\CreateAccount\CreateAccount;
use Src\Account\Application\Usecase\Command\CreateAccount\CreateAccountInterface;
use Src\Account\Application\Usecase\Command\CreateBlock\CreateBlock;
use Src\Account\Application\Usecase\Command\CreateBlock\CreateBlockInterface;
use Src\Account\Application\Usecase\Command\CreateFollow\CreateFollow;
use Src\Account\Application\Usecase\Command\CreateFollow\CreateFollowInterface;
use Src\Account\Application\Usecase\Command\RejectFollowRequest\RejectFollowRequest;
use Src\Account\Application\Usecase\Command\RejectFollowRequest\RejectFollowRequestInterface;
use Src\Account\Application\Usecase\Command\RemoveBlock\RemoveBlock;
use Src\Account\Application\Usecase\Command\RemoveBlock\RemoveBlockInterface;
use Src\Account\Application\Usecase\Command\RemoveFollowRequest\RemoveFollowRequest;
use Src\Account\Application\Usecase\Command\RemoveFollowRequest\RemoveFollowRequestInterface;
use Src\Account\Application\Usecase\Command\UpdateAccountProfile\UpdateAccountProfile;
use Src\Account\Application\Usecase\Command\UpdateAccountProfile\UpdateAccountProfileInterface;
use Src\Account\Application\Usecase\Query\GetAccountDetails\GetAccountDetailsInterface;
use Src\Account\Application\Usecase\Query\GetAccountPosts\GetAccountPostsInterface;
use Src\Account\Application\Usecase\Query\GetAccountRoutinePosts\GetAccountRoutinePostsInterface;
use Src\Account\Application\Usecase\Query\GetFavoriteTagPosts\GetFavoriteTagPostsInterface;
use Src\Account\Application\Usecase\Query\GetFollowingAccounts\GetFollowingAccountsInterface;
use Src\Account\Application\Usecase\Query\GetFollowingPosts\GetFollowingPostsInterface;
use Src\Account\Application\Usecase\Query\GetMyBlocks\GetMyBlocksInterface;
use Src\Account\Application\Usecase\Query\GetPopularRoutinePosts\GetPopularRoutinePostsInterface;
use Src\Account\Application\Usecase\Query\GetReceivedFollowRequests\GetReceivedFollowRequestsInterface;
use Src\Account\Application\Usecase\Query\GetSentFollowRequests\GetSentFollowRequestsInterface;
use Src\Account\Application\Usecase\Query\SearchAccounts\SearchAccountsInterface;
use Src\Account\Domain\Factory\AccountFactoryInterface;
use Src\Account\Domain\Factory\BlockFactoryInterface;
use Src\Account\Domain\Factory\FollowFactoryInterface;
use Src\Account\Domain\Factory\FollowRequestFactoryInterface;
use Src\Account\Domain\Repository\AccountRepositoryInterface;
use Src\Account\Domain\Repository\BlockRepositoryInterface;
use Src\Account\Domain\Repository\FollowRepositoryInterface;
use Src\Account\Domain\Repository\FollowRequestRepositoryInterface;
use Src\Account\Infrastructure\Factory\AccountFactory;
use Src\Account\Infrastructure\Factory\BlockFactory;
use Src\Account\Infrastructure\Factory\FollowFactory;
use Src\Account\Infrastructure\Factory\FollowRequestFactory;
use Src\Account\Infrastructure\Query\GetAccountDetails\GetAccountDetails;
use Src\Account\Infrastructure\Query\GetAccountPosts\GetAccountPosts;
use Src\Account\Infrastructure\Query\GetAccountRoutinePosts\GetAccountRoutinePosts;
use Src\Account\Infrastructure\Query\GetFavoriteTagPosts\GetFavoriteTagPosts;
use Src\Account\Infrastructure\Query\GetFollowingAccounts\GetFollowingAccounts;
use Src\Account\Infrastructure\Query\GetFollowingPosts\GetFollowingPosts;
use Src\Account\Infrastructure\Query\GetMyBlocks\GetMyBlocks;
use Src\Account\Infrastructure\Query\GetPopularRoutinePosts\GetPopularRoutinePosts;
use Src\Account\Infrastructure\Query\GetReceivedFollowRequests\GetReceivedFollowRequests;
use Src\Account\Infrastructure\Query\GetSentFollowRequests\GetSentFollowRequests;
use Src\Account\Infrastructure\Query\SearchAccounts\SearchAccounts;
use Src\Account\Infrastructure\Repository\AccountRepository;
use Src\Account\Infrastructure\Repository\BlockRepository;
use Src\Account\Infrastructure\Repository\FollowRepository;
use Src\Account\Infrastructure\Repository\FollowRequestRepository;
use Src\Account\Infrastructure\Service\AccountImageConverterService;
use Src\Account\Infrastructure\Service\AccountImageUrlService;
use Src\Account\Infrastructure\Service\LaravelAccountRegistrationMailService;
use Src\Account\Infrastructure\Service\LocalStorageService;
use Src\Account\Infrastructure\Service\S3StorageService;
use Src\Authentication\Application\Service\LoginPasscodeGeneratorServiceInterface;
use Src\Authentication\Application\Service\LoginPasscodeHashServiceInterface;
use Src\Authentication\Application\Service\LoginPasscodeMailServiceInterface;
use Src\Authentication\Application\Service\LoginPasscodeStateServiceInterface;
use Src\Authentication\Application\Service\PasscodeSessionServiceInterface;
use Src\Authentication\Application\Service\PendingSocialRegistrationSessionServiceInterface;
use Src\Authentication\Application\Service\RegistrationPasscodeMailServiceInterface;
use Src\Authentication\Application\Service\RegistrationPasscodeSessionServiceInterface;
use Src\Authentication\Application\Service\RegistrationPasscodeStateServiceInterface;
use Src\Authentication\Application\Service\SocialLoginServiceInterface;
use Src\Authentication\Application\Service\SocialLoginStateServiceInterface;
use Src\Authentication\Application\UseCase\AuthenticateWithPersistentLoginToken\AuthenticateWithPersistentLoginToken;
use Src\Authentication\Application\UseCase\AuthenticateWithPersistentLoginToken\AuthenticateWithPersistentLoginTokenInterface;
use Src\Authentication\Application\Usecase\Command\CompleteSocialLogin\CompleteSocialLogin;
use Src\Authentication\Application\Usecase\Command\CompleteSocialLogin\CompleteSocialLoginInterface;
use Src\Authentication\Application\Usecase\Command\StartSocialLogin\StartSocialLogin;
use Src\Authentication\Application\Usecase\Command\StartSocialLogin\StartSocialLoginInterface;
use Src\Authentication\Application\UseCase\GenerateLoginPasscode\GenerateLoginPasscode;
use Src\Authentication\Application\UseCase\GenerateLoginPasscode\GenerateLoginPasscodeInterface;
use Src\Authentication\Application\UseCase\GeneratePersistentLoginToken\GeneratePersistentLoginToken;
use Src\Authentication\Application\UseCase\GeneratePersistentLoginToken\GeneratePersistentLoginTokenInterface;
use Src\Authentication\Application\UseCase\GenerateRegistrationPasscode\GenerateRegistrationPasscode;
use Src\Authentication\Application\UseCase\GenerateRegistrationPasscode\GenerateRegistrationPasscodeInterface;
use Src\Authentication\Application\UseCase\RevokePersistentLoginToken\RevokePersistentLoginToken;
use Src\Authentication\Application\UseCase\RevokePersistentLoginToken\RevokePersistentLoginTokenInterface;
use Src\Authentication\Application\UseCase\VerifyLoginPasscode\VerifyLoginPasscode;
use Src\Authentication\Application\UseCase\VerifyLoginPasscode\VerifyLoginPasscodeInterface;
use Src\Authentication\Application\UseCase\VerifyRegistrationPasscode\VerifyRegistrationPasscode;
use Src\Authentication\Application\UseCase\VerifyRegistrationPasscode\VerifyRegistrationPasscodeInterface;
use Src\Authentication\Domain\Factory\LoginPasscodeChallengeFactoryInterface;
use Src\Authentication\Domain\Factory\PersistentLoginTokenFactoryInterface;
use Src\Authentication\Domain\Factory\RegistrationPasscodeChallengeFactoryInterface;
use Src\Authentication\Domain\Repository\PersistentLoginTokenRepositoryInterface;
use Src\Authentication\Domain\Repository\SocialLoginConnectionRepositoryInterface;
use Src\Authentication\Infrastructure\Factory\LoginPasscodeChallengeFactory;
use Src\Authentication\Infrastructure\Factory\PersistentLoginTokenFactory;
use Src\Authentication\Infrastructure\Factory\RegistrationPasscodeChallengeFactory;
use Src\Authentication\Infrastructure\Repository\PersistentLoginTokenRepository;
use Src\Authentication\Infrastructure\Repository\SocialLoginConnectionRepository;
use Src\Authentication\Infrastructure\Service\CacheSocialLoginStateService;
use Src\Authentication\Infrastructure\Service\LaravelPasscodeSessionService;
use Src\Authentication\Infrastructure\Service\LaravelPendingSocialRegistrationSessionService;
use Src\Authentication\Infrastructure\Service\LaravelRegistrationPasscodeSessionService;
use Src\Authentication\Infrastructure\Service\LoginPasscodeGeneratorService;
use Src\Authentication\Infrastructure\Service\LoginPasscodeHashService;
use Src\Authentication\Infrastructure\Service\LoginPasscodeMailService;
use Src\Authentication\Infrastructure\Service\RedisLoginPasscodeStateService;
use Src\Authentication\Infrastructure\Service\RedisRegistrationPasscodeStateService;
use Src\Authentication\Infrastructure\Service\RegistrationPasscodeMailService;
use Src\Authentication\Infrastructure\Service\SocialLogin\SocialLoginService;
use Src\Contact\Application\Service\ContactSupportMailServiceInterface;
use Src\Contact\Application\UseCase\SendContactSupportMail\SendContactSupportMail;
use Src\Contact\Application\UseCase\SendContactSupportMail\SendContactSupportMailInterface;
use Src\Contact\Domain\Factory\ContactFactoryInterface;
use Src\Contact\Domain\Repository\AccountRepositoryInterface as ContactAccountRepositoryInterface;
use Src\Contact\Domain\Repository\ContactRepositoryInterface;
use Src\Contact\Infrastructure\Factory\ContactFactory;
use Src\Contact\Infrastructure\Repository\AccountRepository as ContactAccountRepository;
use Src\Contact\Infrastructure\Repository\ContactRepository;
use Src\Contact\Infrastructure\Service\LaravelContactSupportMailService;
use Src\Like\Application\UseCase\CreateLike\CreateLike;
use Src\Like\Application\UseCase\CreateLike\CreateLikeInterface;
use Src\Like\Application\Usecase\Query\GetLikedRoutinePosts\GetLikedRoutinePostsInterface;
use Src\Like\Application\UseCase\RemoveLike\RemoveLike;
use Src\Like\Application\UseCase\RemoveLike\RemoveLikeInterface;
use Src\Like\Domain\Factory\LikeFactoryInterface;
use Src\Like\Domain\Factory\LikeNotificationFactoryInterface;
use Src\Like\Domain\Repository\LikeNotificationRepositoryInterface;
use Src\Like\Domain\Repository\LikeRepositoryInterface;
use Src\Like\Infrastructure\Factory\LikeFactory;
use Src\Like\Infrastructure\Factory\LikeNotificationFactory;
use Src\Like\Infrastructure\Query\GetLikedRoutinePosts\GetLikedRoutinePosts;
use Src\Like\Infrastructure\Repository\LikeNotificationRepository;
use Src\Like\Infrastructure\Repository\LikeRepository;
use Src\ListeningContent\Application\UseCase\CreateListeningContent\CreateListeningContent;
use Src\ListeningContent\Application\UseCase\CreateListeningContent\CreateListeningContentInterface;
use Src\ListeningContent\Application\UseCase\Query\GetAccountListeningContents\GetAccountListeningContentsInterface;
use Src\ListeningContent\Domain\Factory\ListeningContentFactoryInterface;
use Src\ListeningContent\Domain\Repository\ListeningContentRepositoryInterface;
use Src\ListeningContent\Infrastructure\Factory\ListeningContentFactory;
use Src\ListeningContent\Infrastructure\Query\GetAccountListeningContents\GetAccountListeningContents;
use Src\ListeningContent\Infrastructure\Repository\ListeningContentRepository;
use Src\Notification\Application\Usecase\Command\MarkPersonalNotificationAsRead\MarkPersonalNotificationAsRead;
use Src\Notification\Application\Usecase\Command\MarkPersonalNotificationAsRead\MarkPersonalNotificationAsReadInterface;
use Src\Notification\Application\Usecase\Query\GetAnnouncements\GetAnnouncementsInterface;
use Src\Notification\Application\Usecase\Query\GetMyNotifications\GetMyNotificationsInterface;
use Src\Notification\Application\Usecase\Query\GetMyUnreadNotificationCount\GetMyUnreadNotificationCountInterface;
use Src\Notification\Domain\Repository\PersonalNotificationRepositoryInterface;
use Src\Notification\Infrastructure\Query\GetAnnouncements\GetAnnouncements;
use Src\Notification\Infrastructure\Query\GetMyNotifications\GetMyNotifications;
use Src\Notification\Infrastructure\Query\GetMyUnreadNotificationCount\GetMyUnreadNotificationCount;
use Src\Notification\Infrastructure\Repository\PersonalNotificationRepository;
use Src\OpenGraphImage\Application\Service\OpenGraphImageServiceInterface;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageInterface;
use Src\OpenGraphImage\Infrastructure\Query\GetOpenGraphImage\GetOpenGraphImage;
use Src\OpenGraphImage\Infrastructure\Service\OpenGraphImageService;
use Src\Post\Infrastructure\Factory\PostFactory;
use Src\Post\Infrastructure\Repository\PostRepository;
use Src\Report\Application\UseCase\CreateReport\CreateReport;
use Src\Report\Application\UseCase\CreateReport\CreateReportInterface;
use Src\Report\Domain\Factory\ReportFactoryInterface;
use Src\Report\Domain\Repository\AccountRepositoryInterface as ReportAccountRepositoryInterface;
use Src\Report\Domain\Repository\ReportRepositoryInterface;
use Src\Report\Infrastructure\Factory\ReportFactory;
use Src\Report\Infrastructure\Repository\AccountRepository as ReportAccountRepository;
use Src\Report\Infrastructure\Repository\ReportRepository;
use Src\Routine\Application\UseCase\CreateRoutine\CreateRoutine;
use Src\Routine\Application\UseCase\CreateRoutine\CreateRoutineInterface;
use Src\Routine\Application\Usecase\Query\GetCustomizedRoutines\GetCustomizedRoutinesInterface;
use Src\Routine\Application\Usecase\Query\GetRoutineDetails\GetRoutineDetailsInterface;
use Src\Routine\Application\Usecase\Query\GetRoutineExecutionPosts\GetRoutineExecutionPostsInterface;
use Src\Routine\Application\Usecase\Query\SearchRoutines\SearchRoutinesInterface;
use Src\Routine\Domain\Factory\RoutineActionFactoryInterface;
use Src\Routine\Domain\Factory\RoutineFactoryInterface;
use Src\Routine\Domain\Repository\RoutineActionRepositoryInterface;
use Src\Routine\Domain\Repository\RoutineRepositoryInterface;
use Src\Routine\Infrastructure\Factory\RoutineActionFactory;
use Src\Routine\Infrastructure\Factory\RoutineFactory;
use Src\Routine\Infrastructure\Query\GetCustomizedRoutines\GetCustomizedRoutines;
use Src\Routine\Infrastructure\Query\GetRoutineDetails\GetRoutineDetails;
use Src\Routine\Infrastructure\Query\GetRoutineExecutionPosts\GetRoutineExecutionPosts;
use Src\Routine\Infrastructure\Query\SearchRoutines\SearchRoutines;
use Src\Routine\Infrastructure\Repository\RoutineActionRepository;
use Src\Routine\Infrastructure\Repository\RoutineRepository;
use Src\RoutineExecution\Application\UseCase\CompleteRoutineExecutionDraft\CompleteRoutineExecutionDraft;
use Src\RoutineExecution\Application\UseCase\CompleteRoutineExecutionDraft\CompleteRoutineExecutionDraftInterface;
use Src\RoutineExecution\Application\UseCase\CreateRoutineExecutionDraft\CreateRoutineExecutionDraft;
use Src\RoutineExecution\Application\UseCase\CreateRoutineExecutionDraft\CreateRoutineExecutionDraftInterface;
use Src\RoutineExecution\Application\UseCase\DeleteRoutineExecutionDraft\DeleteRoutineExecutionDraft;
use Src\RoutineExecution\Application\UseCase\DeleteRoutineExecutionDraft\DeleteRoutineExecutionDraftInterface;
use Src\RoutineExecution\Application\Usecase\Query\GetAccountRoutineExecutions\GetAccountRoutineExecutionsInterface;
use Src\RoutineExecution\Application\Usecase\Query\GetMostExecutedRoutines\GetMostExecutedRoutinesInterface;
use Src\RoutineExecution\Application\Usecase\Query\GetMyRoutineExecutionDrafts\GetMyRoutineExecutionDraftsInterface;
use Src\RoutineExecution\Application\Usecase\Query\GetMyRoutineExecutionHistory\GetMyRoutineExecutionHistoryInterface;
use Src\RoutineExecution\Application\Usecase\Query\GetRecentExecutedRoutines\GetRecentExecutedRoutinesInterface;
use Src\RoutineExecution\Application\Usecase\Query\GetRoutineExecutionDetails\GetRoutineExecutionDetailsInterface;
use Src\RoutineExecution\Application\UseCase\UpdateRoutineExecutionDraftActions\UpdateRoutineExecutionDraftActions;
use Src\RoutineExecution\Application\UseCase\UpdateRoutineExecutionDraftActions\UpdateRoutineExecutionDraftActionsInterface;
use Src\RoutineExecution\Application\UseCase\UpdateRoutineExecutionDraftMemo\UpdateRoutineExecutionDraftMemo;
use Src\RoutineExecution\Application\UseCase\UpdateRoutineExecutionDraftMemo\UpdateRoutineExecutionDraftMemoInterface;
use Src\RoutineExecution\Domain\Factory\RoutineExecutionActionFactoryInterface;
use Src\RoutineExecution\Domain\Factory\RoutineExecutionDraftFactoryInterface;
use Src\RoutineExecution\Domain\Factory\RoutineExecutionFactoryInterface;
use Src\RoutineExecution\Domain\Repository\AccountRepositoryInterface as RoutineExecutionAccountRepositoryInterface;
use Src\RoutineExecution\Domain\Repository\RoutineExecutionActionDraftRepositoryInterface;
use Src\RoutineExecution\Domain\Repository\RoutineExecutionActionRepositoryInterface;
use Src\RoutineExecution\Domain\Repository\RoutineExecutionDraftRepositoryInterface;
use Src\RoutineExecution\Domain\Repository\RoutineExecutionRepositoryInterface;
use Src\RoutineExecution\Infrastructure\Factory\RoutineExecutionActionFactory;
use Src\RoutineExecution\Infrastructure\Factory\RoutineExecutionDraftFactory;
use Src\RoutineExecution\Infrastructure\Factory\RoutineExecutionFactory;
use Src\RoutineExecution\Infrastructure\Query\GetAccountRoutineExecutions\GetAccountRoutineExecutions;
use Src\RoutineExecution\Infrastructure\Query\GetMostExecutedRoutines\GetMostExecutedRoutines;
use Src\RoutineExecution\Infrastructure\Query\GetMyRoutineExecutionDrafts\GetMyRoutineExecutionDrafts;
use Src\RoutineExecution\Infrastructure\Query\GetMyRoutineExecutionHistory\GetMyRoutineExecutionHistory;
use Src\RoutineExecution\Infrastructure\Query\GetRecentExecutedRoutines\GetRecentExecutedRoutines;
use Src\RoutineExecution\Infrastructure\Query\GetRoutineExecutionDetails\GetRoutineExecutionDetails;
use Src\RoutineExecution\Infrastructure\Repository\AccountRepository as RoutineExecutionAccountRepository;
use Src\RoutineExecution\Infrastructure\Repository\RoutineExecutionActionDraftRepository;
use Src\RoutineExecution\Infrastructure\Repository\RoutineExecutionActionRepository;
use Src\RoutineExecution\Infrastructure\Repository\RoutineExecutionDraftRepository;
use Src\RoutineExecution\Infrastructure\Repository\RoutineExecutionRepository;
use Src\Shared\Application\Service\AuthServiceInterface;
use Src\Shared\Application\Service\HashServiceInterface;
use Src\Shared\Application\Service\UuidServiceInterface;
use Src\Shared\Application\Transaction\TransactionManagerInterface;
use Src\Shared\Domain\Factory\PostFactoryInterface;
use Src\Shared\Domain\Repository\PostRepositoryInterface;
use Src\Shared\Infrastructure\Service\LaravelAuthService;
use Src\Shared\Infrastructure\Service\LaravelHashService;
use Src\Shared\Infrastructure\Transaction\LaravelTransactionManager;
use Src\Support\Application\UseCase\CreateSupport\CreateSupport;
use Src\Support\Application\UseCase\CreateSupport\CreateSupportInterface;
use Src\Support\Application\Usecase\Query\GetMySupports\GetMySupportsInterface;
use Src\Support\Application\UseCase\RemoveSupport\RemoveSupport;
use Src\Support\Application\UseCase\RemoveSupport\RemoveSupportInterface;
use Src\Support\Domain\Factory\SupportFactoryInterface;
use Src\Support\Domain\Factory\SupportNotificationFactoryInterface;
use Src\Support\Domain\Repository\SupportNotificationRepositoryInterface;
use Src\Support\Domain\Repository\SupportRepositoryInterface;
use Src\Support\Infrastructure\Factory\SupportFactory;
use Src\Support\Infrastructure\Factory\SupportNotificationFactory;
use Src\Support\Infrastructure\Query\GetMySupports\GetMySupports;
use Src\Support\Infrastructure\Repository\SupportNotificationRepository;
use Src\Support\Infrastructure\Repository\SupportRepository;
use Src\Tag\Application\UseCase\CreateTag\CreateTag;
use Src\Tag\Application\UseCase\CreateTag\CreateTagInterface;
use Src\Tag\Application\Usecase\Query\GetPickupTags\GetPickupTagsInterface;
use Src\Tag\Application\Usecase\Query\GetPopularTags\GetPopularTagsInterface;
use Src\Tag\Application\Usecase\Query\GetTags\GetTagsInterface;
use Src\Tag\Domain\Factory\TagFactoryInterface;
use Src\Tag\Domain\Repository\TagRepositoryInterface;
use Src\Tag\Infrastructure\Factory\TagFactory;
use Src\Tag\Infrastructure\Query\GetPickupTags\GetPickupTags;
use Src\Tag\Infrastructure\Query\GetPopularTags\GetPopularTags;
use Src\Tag\Infrastructure\Query\GetTags\GetTags;
use Src\Tag\Infrastructure\Repository\TagRepository;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuthServiceInterface::class, LaravelAuthService::class);
        $this->app->bind(HashServiceInterface::class, LaravelHashService::class);

        $this->app->bind(LoginPasscodeGeneratorServiceInterface::class, LoginPasscodeGeneratorService::class);
        $this->app->bind(LoginPasscodeHashServiceInterface::class, LoginPasscodeHashService::class);
        $this->app->bind(LoginPasscodeMailServiceInterface::class, LoginPasscodeMailService::class);
        $this->app->bind(LoginPasscodeStateServiceInterface::class, RedisLoginPasscodeStateService::class);
        $this->app->bind(PasscodeSessionServiceInterface::class, LaravelPasscodeSessionService::class);
        $this->app->bind(LoginPasscodeChallengeFactoryInterface::class, LoginPasscodeChallengeFactory::class);
        $this->app->bind(PersistentLoginTokenFactoryInterface::class, PersistentLoginTokenFactory::class);
        $this->app->bind(GenerateLoginPasscodeInterface::class, GenerateLoginPasscode::class);
        $this->app->bind(GeneratePersistentLoginTokenInterface::class, GeneratePersistentLoginToken::class);
        $this->app->bind(AuthenticateWithPersistentLoginTokenInterface::class, AuthenticateWithPersistentLoginToken::class);
        $this->app->bind(RevokePersistentLoginTokenInterface::class, RevokePersistentLoginToken::class);
        $this->app->bind(VerifyLoginPasscodeInterface::class, VerifyLoginPasscode::class);
        $this->app->bind(RegistrationPasscodeMailServiceInterface::class, RegistrationPasscodeMailService::class);
        $this->app->bind(RegistrationPasscodeStateServiceInterface::class, RedisRegistrationPasscodeStateService::class);
        $this->app->bind(RegistrationPasscodeSessionServiceInterface::class, LaravelRegistrationPasscodeSessionService::class);
        $this->app->bind(RegistrationPasscodeChallengeFactoryInterface::class, RegistrationPasscodeChallengeFactory::class);
        $this->app->bind(GenerateRegistrationPasscodeInterface::class, GenerateRegistrationPasscode::class);
        $this->app->bind(VerifyRegistrationPasscodeInterface::class, VerifyRegistrationPasscode::class);
        $this->app->bind(PendingSocialRegistrationSessionServiceInterface::class, LaravelPendingSocialRegistrationSessionService::class);
        $this->app->bind(SocialLoginStateServiceInterface::class, CacheSocialLoginStateService::class);
        $this->app->bind(SocialLoginServiceInterface::class, SocialLoginService::class);
        $this->app->bind(SocialLoginConnectionRepositoryInterface::class, SocialLoginConnectionRepository::class);
        $this->app->bind(PersistentLoginTokenRepositoryInterface::class, PersistentLoginTokenRepository::class);
        $this->app->bind(StartSocialLoginInterface::class, StartSocialLogin::class);
        $this->app->bind(CompleteSocialLoginInterface::class, CompleteSocialLogin::class);
        $this->app->bind(UuidServiceInterface::class, LaravelUuidServices::class);
        $this->app->bind(AccountFactoryInterface::class, AccountFactory::class);
        $this->app->bind(AccountRepositoryInterface::class, AccountRepository::class);
        $this->app->bind(AccountRegistrationMailServiceInterface::class, LaravelAccountRegistrationMailService::class);
        $this->app->bind(ContactFactoryInterface::class, ContactFactory::class);
        $this->app->bind(ContactAccountRepositoryInterface::class, ContactAccountRepository::class);
        $this->app->bind(ContactRepositoryInterface::class, ContactRepository::class);
        $this->app->bind(ContactSupportMailServiceInterface::class, LaravelContactSupportMailService::class);
        $this->app->bind(SendContactSupportMailInterface::class, SendContactSupportMail::class);
        $this->app->bind(AccountImageConverterServiceInterface::class, AccountImageConverterService::class);
        $this->app->bind(AccountImageUrlServiceInterface::class, AccountImageUrlService::class);
        $this->app->bind(
            StorageServiceInterface::class,
            config('account.images.storage') === 's3'
                ? S3StorageService::class
                : LocalStorageService::class,
        );
        $this->app->bind(CreateAccountInterface::class, CreateAccount::class);
        $this->app->bind(ListeningContentFactoryInterface::class, ListeningContentFactory::class);
        $this->app->bind(ListeningContentRepositoryInterface::class, ListeningContentRepository::class);
        $this->app->bind(CreateListeningContentInterface::class, CreateListeningContent::class);
        $this->app->bind(GetAccountListeningContentsInterface::class, GetAccountListeningContents::class);
        $this->app->bind(GetOpenGraphImageInterface::class, GetOpenGraphImage::class);
        $this->app->bind(OpenGraphImageServiceInterface::class, OpenGraphImageService::class);
        $this->app->bind(UpdateAccountProfileInterface::class, UpdateAccountProfile::class);
        $this->app->bind(ChangeAccountStatusInterface::class, ChangeAccountStatus::class);
        $this->app->bind(ChangeAccountVisibilityInterface::class, ChangeAccountVisibility::class);
        $this->app->bind(ChangeAccountUiModeInterface::class, ChangeAccountUiMode::class);
        $this->app->bind(ChangeSupportNotificationsInterface::class, ChangeSupportNotifications::class);
        $this->app->bind(ChangeLikeNotificationsInterface::class, ChangeLikeNotifications::class);
        $this->app->bind(GetAccountDetailsInterface::class, GetAccountDetails::class);
        $this->app->bind(GetAccountRoutinePostsInterface::class, GetAccountRoutinePosts::class);

        $this->app->bind(GetMyBlocksInterface::class, GetMyBlocks::class);
        $this->app->bind(GetReceivedFollowRequestsInterface::class, GetReceivedFollowRequests::class);
        $this->app->bind(GetSentFollowRequestsInterface::class, GetSentFollowRequests::class);
        $this->app->bind(TagFactoryInterface::class, TagFactory::class);
        $this->app->bind(TagRepositoryInterface::class, TagRepository::class);
        $this->app->bind(CreateTagInterface::class, CreateTag::class);
        $this->app->bind(GetPickupTagsInterface::class, GetPickupTags::class);
        $this->app->bind(GetPopularTagsInterface::class, GetPopularTags::class);
        $this->app->bind(GetTagsInterface::class, GetTags::class);
        $this->app->bind(TransactionManagerInterface::class, LaravelTransactionManager::class);
        $this->app->bind(LikeFactoryInterface::class, LikeFactory::class);
        $this->app->bind(LikeNotificationFactoryInterface::class, LikeNotificationFactory::class);
        $this->app->bind(LikeRepositoryInterface::class, LikeRepository::class);
        $this->app->bind(LikeNotificationRepositoryInterface::class, LikeNotificationRepository::class);

        $this->app->bind(CreateLikeInterface::class, CreateLike::class);
        $this->app->bind(RemoveLikeInterface::class, RemoveLike::class);

        $this->app->bind(GetLikedRoutinePostsInterface::class, GetLikedRoutinePosts::class);
        $this->app->bind(GetRecentExecutedRoutinesInterface::class, GetRecentExecutedRoutines::class);
        $this->app->bind(GetMostExecutedRoutinesInterface::class, GetMostExecutedRoutines::class);
        $this->app->bind(PersonalNotificationRepositoryInterface::class, PersonalNotificationRepository::class);
        $this->app->bind(GetMyNotificationsInterface::class, GetMyNotifications::class);
        $this->app->bind(GetMyUnreadNotificationCountInterface::class, GetMyUnreadNotificationCount::class);
        $this->app->bind(GetAnnouncementsInterface::class, GetAnnouncements::class);
        $this->app->bind(MarkPersonalNotificationAsReadInterface::class, MarkPersonalNotificationAsRead::class);
        $this->app->bind(FollowFactoryInterface::class, FollowFactory::class);
        $this->app->bind(FollowRepositoryInterface::class, FollowRepository::class);
        $this->app->bind(FollowRequestFactoryInterface::class, FollowRequestFactory::class);
        $this->app->bind(FollowRequestRepositoryInterface::class, FollowRequestRepository::class);

        $this->app->bind(CreateFollowInterface::class, CreateFollow::class);
        $this->app->bind(ApproveFollowRequestInterface::class, ApproveFollowRequest::class);
        $this->app->bind(RejectFollowRequestInterface::class, RejectFollowRequest::class);
        $this->app->bind(RemoveFollowRequestInterface::class, RemoveFollowRequest::class);
        $this->app->bind(GetFollowingPostsInterface::class, GetFollowingPosts::class);
        $this->app->bind(GetAccountPostsInterface::class, GetAccountPosts::class);
        $this->app->bind(GetFollowingAccountsInterface::class, GetFollowingAccounts::class);
        $this->app->bind(GetPopularRoutinePostsInterface::class, GetPopularRoutinePosts::class);
        $this->app->bind(SearchAccountsInterface::class, SearchAccounts::class);
        $this->app->bind(GetFavoriteTagPostsInterface::class, GetFavoriteTagPosts::class);
        $this->app->bind(BlockFactoryInterface::class, BlockFactory::class);
        $this->app->bind(BlockRepositoryInterface::class, BlockRepository::class);
        $this->app->bind(CreateBlockInterface::class, CreateBlock::class);
        $this->app->bind(RemoveBlockInterface::class, RemoveBlock::class);
        $this->app->bind(SupportFactoryInterface::class, SupportFactory::class);
        $this->app->bind(SupportNotificationFactoryInterface::class, SupportNotificationFactory::class);
        $this->app->bind(SupportNotificationRepositoryInterface::class, SupportNotificationRepository::class);
        $this->app->bind(SupportRepositoryInterface::class, SupportRepository::class);
        $this->app->bind(CreateSupportInterface::class, CreateSupport::class);
        $this->app->bind(RemoveSupportInterface::class, RemoveSupport::class);
        $this->app->bind(GetMySupportsInterface::class, GetMySupports::class);
        $this->app->bind(RoutineFactoryInterface::class, RoutineFactory::class);
        $this->app->bind(RoutineRepositoryInterface::class, RoutineRepository::class);
        $this->app->bind(RoutineActionFactoryInterface::class, RoutineActionFactory::class);
        $this->app->bind(RoutineActionRepositoryInterface::class, RoutineActionRepository::class);
        $this->app->bind(PostFactoryInterface::class, PostFactory::class);
        $this->app->bind(PostRepositoryInterface::class, PostRepository::class);
        $this->app->bind(CreateRoutineInterface::class, CreateRoutine::class);

        $this->app->bind(GetCustomizedRoutinesInterface::class, GetCustomizedRoutines::class);
        $this->app->bind(GetRoutineDetailsInterface::class, GetRoutineDetails::class);
        $this->app->bind(GetRoutineExecutionPostsInterface::class, GetRoutineExecutionPosts::class);
        $this->app->bind(SearchRoutinesInterface::class, SearchRoutines::class);
        $this->app->bind(RoutineExecutionFactoryInterface::class, RoutineExecutionFactory::class);
        $this->app->bind(RoutineExecutionDraftFactoryInterface::class, RoutineExecutionDraftFactory::class);
        $this->app->bind(RoutineExecutionAccountRepositoryInterface::class, RoutineExecutionAccountRepository::class);
        $this->app->bind(RoutineExecutionActionFactoryInterface::class, RoutineExecutionActionFactory::class);
        $this->app->bind(RoutineExecutionRepositoryInterface::class, RoutineExecutionRepository::class);
        $this->app->bind(RoutineExecutionDraftRepositoryInterface::class, RoutineExecutionDraftRepository::class);
        $this->app->bind(CompleteRoutineExecutionDraftInterface::class, CompleteRoutineExecutionDraft::class);
        $this->app->bind(DeleteRoutineExecutionDraftInterface::class, DeleteRoutineExecutionDraft::class);
        $this->app->bind(CreateRoutineExecutionDraftInterface::class, CreateRoutineExecutionDraft::class);
        $this->app->bind(UpdateRoutineExecutionDraftMemoInterface::class, UpdateRoutineExecutionDraftMemo::class);
        $this->app->bind(UpdateRoutineExecutionDraftActionsInterface::class, UpdateRoutineExecutionDraftActions::class);
        $this->app->bind(RoutineExecutionActionRepositoryInterface::class, RoutineExecutionActionRepository::class);
        $this->app->bind(RoutineExecutionActionDraftRepositoryInterface::class, RoutineExecutionActionDraftRepository::class);
        $this->app->bind(GetAccountRoutineExecutionsInterface::class, GetAccountRoutineExecutions::class);
        $this->app->bind(GetMyRoutineExecutionHistoryInterface::class, GetMyRoutineExecutionHistory::class);
        $this->app->bind(GetMyRoutineExecutionDraftsInterface::class, GetMyRoutineExecutionDrafts::class);
        $this->app->bind(GetRoutineExecutionDetailsInterface::class, GetRoutineExecutionDetails::class);
        $this->app->bind(ReportFactoryInterface::class, ReportFactory::class);
        $this->app->bind(ReportAccountRepositoryInterface::class, ReportAccountRepository::class);
        $this->app->bind(ReportRepositoryInterface::class, ReportRepository::class);
        $this->app->bind(CreateReportInterface::class, CreateReport::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('passcode-send', static function (Request $request): array {
            $response = static function (Request $request, array $headers) {
                return response()->json([
                    'message' => 'Too Many Attempts.',
                    'retry_after' => (int) $headers['Retry-After'],
                ], 429, $headers);
            };

            return [
                Limit::perMinutes(10, 5)->by('ip:'.$request->ip())->response($response),
                Limit::perMinutes(10, 5)->by('email:'.strtolower((string) $request->input('email_address')))->response($response),
            ];
        });

        RateLimiter::for('contact-support-mail', static function (Request $request): Limit {
            return Limit::perHour(3)->by('account:'.(string) $request->session()->get('account_identifier'));
        });

        RateLimiter::for('open-graph-image', static function (Request $request): Limit|JsonResponse {
            $accountIdentifier = app(AuthServiceInterface::class)->accountIdentifier();
            if ($accountIdentifier === null) {
                return new JsonResponse([], 401);
            }

            return Limit::perMinute(10)->by($accountIdentifier)->response(
                static fn (Request $request, array $headers): JsonResponse => new JsonResponse([], 429, $headers),
            );
        });
    }
}
