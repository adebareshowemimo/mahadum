// Shared shapes for the Mahadum360 API. These mirror the Laravel API resources
// (UserResource, FamilyResource, MeController) — keep them in sync with the backend.

import type { SignupDiscoveryInput } from '@/lib/seo/discovery'

export type Role =
  | 'super_admin'
  | 'content_owner'
  | 'teacher'
  | 'supervisor'
  | 'school_admin'
  | 'parent'
  | 'student'

/** The user object returned inside the login/register token response (UserResource). */
export interface ApiUser {
  id: number
  first_name: string
  last_name: string
  name: string
  email: string
  username: string | null
  locale: string | null
  roles: Role[]
  active_organization_id: number | null
}

/** Successful response from POST /auth/login, /auth/register, /auth/google. */
export interface AuthSession {
  token: string
  token_type: string
  expires_at: string
  abilities: string[]
  user: ApiUser
}

/** Token-only response from POST /auth/refresh. */
export interface RefreshedToken {
  token: string
  token_type: string
  expires_at: string
}

export interface LearnerProfile {
  id: number
  display_name: string
  avatar_id: number | null
  avatar_url: string | null
  age_band: string | null
  current_level: number | null
  learning_level?: LearningLevel
  target_language?: string | null
  learning_goal?: string | null
  /** True for child profiles (no own user account). */
  is_child: boolean
  school_name?: string | null
  /** Requires a parental PIN to switch into. */
  pin_protected: boolean
  coin_balance: number
}

export interface LearningLevel {
  number: number
  name: string
  lifetime_xp: number
  next_level_xp: number | null
}

export interface Family {
  id: number
  name: string
  child_limit: number
  learners?: LearnerProfile[]
}

export interface OrganizationMembership {
  id: number
  name: string | null
  role: string
}

/** Capability flags derived from the active plan (or Free defaults). */
export interface Entitlements {
  tier: string
  tier_name: string
  ads: boolean
  offline_download: boolean
  unlimited_hearts: boolean
  family_dashboard: boolean
  teacher_analytics: boolean
  max_profiles: number
}

export type EntitlementFeature = keyof Pick<
  Entitlements,
  'offline_download' | 'unlimited_hearts' | 'family_dashboard' | 'teacher_analytics'
>

export interface SubscriptionInfo {
  id: number
  status: string
  method: string
  plan_code: string | null
  plan_name: string | null
  renews_at: string | null
}

/** Response from GET /me — the canonical session snapshot used across the app. */
export interface Me {
  user: {
    id: number
    first_name: string
    last_name: string
    name: string
    email: string
    email_verified: boolean
    signup_account_type?: string | null
    account_type?: 'single' | 'family' | 'teacher' | 'school' | 'institution'
    capabilities?: string[]
    roles: Role[]
  }
  families: Family[]
  /** Direct/adult learner profiles owned by the signed-in user. */
  learner_profiles: LearnerProfile[]
  organizations: OrganizationMembership[]
  active_organization_id: number | null
  active_child_profile_id?: number | null
  child_restricted?: boolean
  subscription: SubscriptionInfo | null
  entitlements: Entitlements
}

export interface Plan {
  id: number
  code: string
  name: string
  price_minor: number
  currency: string
  interval: string
  audience?: string | null
  max_profiles: number | null
  features: Record<string, boolean | number | string>
}

export interface SubscriptionHistoryRow {
  id: number
  status: string
  method: string
  payment_gateway: 'monnify' | 'paystack' | 'flutterwave' | null
  plan_code: string | null
  plan_name: string | null
  price_minor: number | null
  started_at: string | null
  renews_at: string | null
  cancelled_at: string | null
}

export interface CreateSubscriptionInput {
  plan_id: number
  method: 'card' | 'invoice'
  promo_code?: string
  gateway?: 'monnify' | 'paystack' | 'flutterwave'
}

export interface SubscriptionGateways {
  available: ('monnify' | 'paystack' | 'flutterwave')[]
  default: 'monnify' | 'paystack' | 'flutterwave' | null
}

export interface PromoPreview {
  code: string
  price_minor: number
  discount_minor: number
  final_minor: number
}

export type TelcoOperator = 'mtn' | 'airtel' | 'glo' | 't2'

export interface TelcoStatus {
  state: string
  grace_until: string | null
  next_attempt_at: string | null
}

export interface DataBundle {
  product_code: string
  biller_code: string
  name: string
  amount_minor: number | null
  price_type: string
  currency: string
  duration: number | null
  duration_unit: string | null
}

export interface DataOffer extends DataBundle {
  provider: 'monnify' | 'flutterwave'
}

export interface DataBiller {
  code: string
  name: string
}

export interface DataBundlePurchase {
  purchase_id: number
  status: 'awaiting_payment' | 'processing' | 'success' | 'failed' | 'payment_failed' | 'needs_review'
  amount_minor: number
  product_name: string
  phone_number: string
  checkout_url: string | null
  payment_reference: string
    bill_tx_ref?: string | null
    payment_provider?: 'monnify' | 'flutterwave'
    fulfillment_provider?: 'monnify' | 'flutterwave'
  payment_confirmed?: boolean
  delivery_started?: boolean
  created_at?: string | null
  paid_at?: string | null
  check_issue?: 'provider_unavailable'
}

export interface AppLanguage {
  id: number
  code: string
  name: string
  script?: string
  rtl?: boolean
}

// ---- Family hub ----

export interface WalletBalance {
  coin_balance: number
  coin_price_minor?: number
  /** Cash balance in minor units (e.g. kobo). */
  currency_minor: number
  currency: string
  funding_gateways?: ('monnify' | 'paystack' | 'flutterwave')[]
  funding_transactions?: WalletFundingTransaction[]
  report?: FamilyWalletReport
}

export interface FamilyWalletReport {
  total_coins: number
  coins_added: number
  coins_spent: number
  accounts: { name: string; coin_balance: number; ledger_balance: number; reconciled: boolean }[]
  coin_reconciled: boolean
  cash: {
    balance_minor: number
    confirmed_funding_minor: number
    coin_purchases_minor: number
    unexplained_minor: number
    reconciled: boolean
    accounts: { name: string; balance_minor: number; expected_minor: number; reconciled: boolean }[]
  }
  coin_sources: { source: string; net_coins: number }[]
  activity: { id: number; account: string; type: string; source: string; amount: number; balance_after: number; created_at: string }[]
  cash_activity: { id: number; account: string; type: string; source: string; amount_minor: number; balance_after_minor: number; created_at: string }[]
}

export interface WalletFundingTransaction {
  id: number
  gateway: 'monnify' | 'paystack' | 'flutterwave'
  amount_minor: number
  currency: string
  status: string
  created_at: string
}

export interface FamilyOverview {
  id: number
  name: string
  child_limit: number
  pending_study_rewards?: number
  wallet: WalletBalance
  parent: { id: number; name: string; email: string }
  learners: {
    id: number
    display_name: string
    avatar_id: number | null
    avatar_url: string | null
    is_child: boolean
    pin_protected: boolean
    coin_balance: number
    currency_minor: number
    lessons_completed?: number
    streak_days?: number
    speaking_score?: number | null
    rank?: number | null
  }[]
}

export interface ChildCoinTransaction {
  id: number
  type: 'credit' | 'debit'
  source: string
  amount: number
  balance_after: number | null
  created_at: string
}

export interface ChildDetail {
  id: number
  display_name: string
  learning_goal?: string | null
  avatar_id: number | null
  avatar_url: string | null
  age_band: string | null
  current_level: number | null
  starting_level_position?: number | null
  starting_level_options?: number[]
  target_language: string | null
  pin_protected: boolean
  /** Balance of this child's learner-owned, ledger-backed wallet. */
  coin_balance: number
  currency_minor: number
  coin_transactions: ChildCoinTransaction[]
  teachers?: { name: string; years_experience: number | null; native_language: string | null; state: string | null; dialects: string[] }[]
}
export interface TeacherProfileFields { years_experience: number | null; native_language: string | null; state: string | null; dialects: string[] }

export type ChoreStatus = 'active' | 'pending_review' | 'approved' | 'rejected'

export interface Chore {
  id: number
  title: string
  status: ChoreStatus
  coin_reward: number
  assignee: string | null
  due_at: string | null
}

export type ChoreDecision = 'approve' | 'reject' | 'more_evidence'
export type AssignmentDecision = 'approve' | 'reject'

export interface AssignmentReviewItem {
  id: number
  learner_profile_id: number
  lesson_component_id: number
  parent_review_status: string
  learner: string | null
  prompt: string | null
  expected_media: string | null
  coin_reward: number
  media_url: string | null
}

export interface ReviewQueue {
  chores: { chore_id: number; title: string; assignee: string | null; coin_reward: number; status: ChoreStatus; evidence_type?: string | null; submitted_at?: string | null }[]
  speaking: { id: number; learner_profile_id: number; lesson_component_id: number; status: string }[]
  assignments: AssignmentReviewItem[]
  class_assignments?: { id: number; learner: string | null; title: string; coin_reward: number; text_body: string | null; feedback: string | null; media_url?: string | null; media_type?: string | null }[]
}

export interface LearnerTasks {
  chores: { id: number; title: string; description: string | null; coin_reward: number; status: ChoreStatus; due_at: string | null; review_decision: ChoreDecision | null }[]
  assignments: { id: number; title: string; instructions: string | null; class_name: string; coin_reward: number; status: 'submitted' | 'graded' | null; due_at: string | null; feedback: string | null; parent_review_status: string | null; linked_lesson_id?: number | null; score?: number | null }[]
}

export interface StudentAnalytics {
  learner: { id: number; display_name: string | null }
  lessons: { id: number; title: string | null; status: string; score: number | null; completed_at: string | null }[]
  quizzes: { id: number; quiz_id: number; attempt_no: number; score: number | null; completed_at: string | null }[]
  speaking: { id: number; lesson_component_id: number; status: string; created_at: string | null }[]
  assignments: { id: number; title: string; status: string; score: number | null; feedback: string | null }[]
}

export interface AddChildInput {
  display_name: string
  pin: string
  date_of_birth?: string
  age_band?: string
  target_language_id?: number
  learning_goal?: string
  /** Verifiable parental consent — required by the API for every child. */
  consent: boolean
}

export interface CreateChoreInput {
  title: string
  description?: string
  assignee_learner_profile_id: number
  coin_reward: number
  due_at?: string
}

// ---- Learner app ----

export type NodeState = 'locked' | 'active' | 'completed'

export interface PathNode {
  access_reason?: string | null
  is_free?: boolean
  /** Read-only compatibility alias for the level access setting. */
  is_free_preview?: boolean
  lesson_id: number
  title: string
  state: NodeState
  position: number
}

export interface PathUnit {
  title: string
  nodes: PathNode[]
}

export interface LearnerPath {
  units: PathUnit[]
  learning_goal?: LearningGoal | null
  completed_lessons?: number
  suggested_lessons?: { lesson_id: number; title: string }[]
}

export interface LearningGoal {
  key: string
  label: string
  message: string
}

export interface CourseSummary {
  id: number
  title: string
  description: string | null
  level_band: string | null
  status: string
  is_published: boolean
  /** Present when the catalogue is requested for a specific learner. */
  is_enrolled?: boolean
  language?: string | null
  /** Present on admin/CMS listings (course owner name, level count). */
  owner?: string | null
  levels_count?: number
}

export interface CourseCatalogQuery {
  learner_id?: number
  q?: string
  language?: string
  level?: string
  page?: number
  per_page?: number
}

export interface CourseCatalogPage extends Paginated<CourseSummary> {
  filters: { levels: string[] }
}

/** A lesson published by a course-level publish. */
export interface PublishedLesson {
  lesson_id: number
  title: string
  /** What the lesson is still missing. Only set on `lessons_incomplete`. */
  reasons?: string[]
}

/**
 * Publishing a course publishes every draft lesson in it, unconditionally.
 * `lessons_incomplete` lists the ones that went live below the content bar
 * (missing a video or quiz, a question with no correct answer) — they are
 * published, but worth going back to.
 */
export interface CoursePublishResult {
  course: CourseSummary
  lessons_published: PublishedLesson[]
  lessons_incomplete: PublishedLesson[]
}

export interface AdminCoursesQuery {
  q?: string
  language?: string
  status?: string
  page?: number
}

// ---- Content authoring (CMS) ----

export interface MediaAsset {
  id: number
  type: string
  url: string
  original_name?: string | null
  folder?: string | null
  title?: string | null
  description?: string | null
  tags?: string[]
  created_at: string | null
}

export interface UpdateMediaAssetInput {
  title?: string | null
  description?: string | null
  tags?: string[] | null
  folder?: string | null
}

export interface MediaQuery {
  q?: string
  type?: string
  folder?: string
  per_page?: number
  page?: number
}

export interface MediaFolder {
  name: string | null
  total: number
  video_count: number
}

export interface MediaLibraryPage extends Paginated<MediaAsset> {
  folders: MediaFolder[]
  meta: Paginated<MediaAsset>['meta'] & {
    type_counts: Record<string, number>
  }
}

export interface AuthorComponent {
  id: number
  type: string
  position: number
  title: string | null
  is_required: boolean
  xp_value: number
  settings: Record<string, unknown> | null
  detail: Record<string, unknown> | null
}

export interface AuthorLesson {
  is_free?: boolean
  /** Read-only compatibility alias for the level access setting. */
  is_free_preview?: boolean
  id: number
  language_id?: number | null
  standalone_level?: number | null
  library_set_level_id?: number | null
  kind: 'lesson' | 'proverb' | 'trivia'
  title: string
  summary?: string | null
  position: number
  est_minutes: number | null
  is_locked_by_default: boolean
  version?: number
  published_at: string | null
  is_published: boolean
  components?: AuthorComponent[]
}

export interface LibrarySetLesson {
  est_minutes?: number | null
  id: number
  title: string
  summary: string | null
  position: number
  published_at: string | null
  completed: boolean
  access_reason: string | null
}

export interface LibrarySetLevel {
  id: number
  title: string
  position: number
  is_free: boolean
  lessons: LibrarySetLesson[]
}

export interface LibrarySetSummary {
  owner?: string | null
  level_band?: string | null
  id: number
  kind: 'proverb' | 'trivia'
  title: string
  description: string | null
  language_id: number
  language: string | null
  status: 'draft' | 'published' | 'archived'
  levels_count: number
  lessons_count: number
  completed_count: number
  levels: LibrarySetLevel[] | null
}

export interface AuthorLevel {
  is_free?: boolean
  id: number
  title: string
  position: number
  has_assessment: boolean
  lessons?: AuthorLesson[]
}

export interface CreateCourseInput {
  language_id: number
  title: string
  description?: string
  level_band?: string
}

export interface CreateLevelInput {
  is_free?: boolean
  title: string
  position?: number
  has_assessment?: boolean
}

export interface CreateLessonInput {
  title: string
  summary?: string | null
  kind?: 'lesson' | 'proverb' | 'trivia'
  est_minutes?: number
  position?: number
  is_locked_by_default?: boolean
  language_id?: number
  standalone_level?: number
}

export interface LibraryLesson {
  id: number
  title: string
  summary: string | null
  kind: 'proverb' | 'trivia'
  level: number
  level_title: string
  language: string
  est_minutes: number | null
  is_published: boolean
  access_reason: string | null
  proverb_count: number
  question_count: number
  formats?: Array<'video' | 'text' | 'quiz'>
  time_limit_seconds: number | null
  has_audio: boolean
  sample_proverb: string | null
  sample_meaning: string | null
}

export type StoryAgeBand = '0_5' | '6_12' | '13_17' | '18_plus' | 'folklore'
export type StoryFormat = 'colouring' | 'tracing' | 'animated' | 'reading' | 'video' | 'text' | 'quiz'

export interface StorySummary {
  id: number
  title: string
  summary: string | null
  language_id: number
  level: number
  language: string
  age_band: StoryAgeBand
  format: StoryFormat
  price_minor: number
  preview_count: number
  cover_url: string | null
  pages_count: number
  questions_count: number
  published_at?: string | null
  purchased?: boolean
  can_purchase?: boolean
  resume_position?: number
}

export interface StoryPage {
  id: number
  position: number
  title: string | null
  body: string | null
  has_image?: boolean
  image_url?: string | null
}

export interface StoryDetail extends StorySummary {
  pages: StoryPage[]
  questions: Array<{ id: number; position: number; prompt: string; options: string[]; correct_index?: number; explanation?: string | null }>
  has_preview_video?: boolean
  has_full_video?: boolean
  preview_video_url?: string | null
  full_video_url?: string | null
  preview_ends_at?: number | null
}

export interface StoryPurchase {
  id: number
  story_id: number
  status: string
  provider: string
  amount_minor: number
  checkout_url: string | null
  reference?: string
  paid_at?: string | null
  story_title?: string
}

export interface SubscriptionConfirmation {
  status: string
  plan_name: string
  amount_minor: number
  currency: string
  gateway: string | null
  reference: string
  receipt_id: number | null
  paid_at: string | null
  renews_at: string | null
}

/** Question types the grader supports (option-based, ordered, pairs + free-text). */
export type QuestionType =
  | 'mcq_single'
  | 'mcq_multi'
  | 'true_false'
  | 'fill_blank'
  | 'listen_and_respond'
  | 'complete_the_chat'
  | 'word_bank'
  | 'match_pairs'
  | 'type_what_you_hear'

export interface AuthorQuestionInput {
  type: QuestionType
  prompt: string
  explanation?: string
  target_text?: string
  points?: number
  prompt_audio_asset_id?: number
  prompt_image_asset_id?: number
  options?: { label: string; is_correct?: boolean; match_target?: string }[]
}

/** Result of parsing an uploaded CSV/XLSX/DOCX of quiz questions (no DB writes). */
export interface QuizImportResult {
  questions: AuthorQuestionInput[]
  errors: { row: number; error: string }[]
  imported: number
}

/** Payload for POST /lessons/{id}/components (one of video/quiz/speaking detail). */
export interface AddComponentInput {
  type: 'video' | 'quiz' | 'speaking' | 'exercise' | 'game' | 'assignment'
  title?: string
  is_required?: boolean
  xp_value?: number
  settings?: Record<string, unknown>
  video?: {
    title: string
    presenter_name?: string
    duration_seconds?: number
    is_cultural?: boolean
    default_quality?: '240p' | '360p' | '720p'
    status?: 'uploading' | 'processing' | 'ready' | 'failed'
    language_id?: number
    source_asset_id?: number
    external_url?: string
  }
  quiz?: {
    title?: string
    pass_threshold?: number
    hearts_enabled?: boolean
    shuffle_questions?: boolean
    max_attempts?: number | null
    time_limit_seconds?: number | null
    xp_per_correct?: number
    questions?: AuthorQuestionInput[]
  }
  speaking?: { prompt_text: string; target_text?: string }
  assignment?: {
    prompt: string
    expected_media?: 'video' | 'audio'
    max_duration_seconds?: number
    coin_reward?: number
  }
  exercise?: {
    mode?: string
    cards?: { front_text: string; back_text: string; mnemonic?: string; audio_asset_id?: number; image_asset_id?: number }[]
  }
  game?: {
    game_type: 'memory' | 'match' | 'tone_pop' | 'word_builder'
    config?: { pairs?: { a: string; b: string }[] }
  }
}

export interface QuizOption {
  id: number
  label: string
}

export interface QuizQuestion {
  id: number
  type: string
  prompt: string
  /** Prompt media for audio/image question types. */
  prompt_audio?: string | null
  prompt_image?: string | null
  options: QuizOption[]
  /** Shuffled right-side pool for match_pairs (pairing stays server-side). */
  match_pool?: string[]
  /** Resume: the active learner already answered this in their open attempt. */
  answered?: boolean
  /** Resume: whether that previous answer was correct (null if unanswered). */
  xp_awarded?: number
  was_correct?: boolean | null
}

export interface VideoPayload {
  duration: number | null
  quality: string | null
  source_type: 'upload' | 'youtube' | string
  /** Direct file URL (local-disk upload). Null until a source is attached, or when source_type=youtube. */
  src: string | null
  /** YouTube URL. Set only when source_type=youtube. */
  external_url: string | null
  hls: string | null
  poster: string | null
  captions: { language: string; src: string; default: boolean }[]
  renditions?: { quality: string; src: string }[]
}

export interface QuizPayload {
  pass_threshold: number
  hearts_enabled: boolean
  max_attempts?: number | null
  time_limit_seconds?: number | null
  xp_per_correct?: number
  questions: QuizQuestion[]
}

export interface SpeakingPayload {
  prompt: string
  target_text: string | null
}

export interface AssignmentPayload {
  prompt: string
  expected_media: string
  max_duration_seconds: number | null
  coin_reward: number
}

export interface ExercisePayload {
  mode: string
  cards: { id: number; front: string; back: string; mnemonic: string | null; audio: string | null; image: string | null }[]
}

export interface GamePayload {
  game_type: string
  pairs: { a: string; b: string }[]
}

export interface PlayComponent {
  id: number
  type: 'video' | 'quiz' | 'speaking' | 'exercise' | 'game' | 'assignment' | string
  position: number
  xp: number
  /** Video gate: learner must finish the clip before the step unlocks. */
  require_watch?: boolean
  /** Saved playhead (seconds) for the active learner, for resume. */
  resume_position?: number
  watched_ranges?: [number, number][]
  /** Whether the active learner already completed this component. */
  completed?: boolean
  video?: VideoPayload | null
  quiz?: QuizPayload | null
  speaking?: SpeakingPayload | null
  assignment?: AssignmentPayload | null
  exercise?: ExercisePayload | null
  game?: GamePayload | null
}

export interface LessonPlay {
  hearts_remaining?: number | null
  lesson: { id: number; title: string; summary?: string | null; est_minutes: number | null }
  components: PlayComponent[]
}

export interface AnswerResult {
  correct: boolean
  correct_answer: {
    option_ids?: number[]
    text?: string
    pairs?: { option_id: number; match_target: string }[]
  }
  explanation: string | null
  hearts_remaining: number | null
  unlimited_hearts?: boolean
  practice_mode?: boolean
  competitive_paused_until?: string | null
  xp_awarded: number
  /** True when a replay past `max_attempts` is graded for practice (nothing scored). */
  attempts_exhausted?: boolean
}

export interface LessonAnalytics {
  lesson: { id: number; title: string }
  learners_started: number
  learners_completed: number
  funnel: { component_id: number; type: string; title: string | null; position: number; reached: number; completed: number }[]
  questions: { question_id: number; prompt: string; type: string; answered: number; correct: number; accuracy: number | null }[]
}

export interface CoursePerformance {
  id: number
  title: string
  language: string
  is_published: boolean
  levels_count: number
  lessons_count: number
  enrollments: number
  /** Enrollment count grouped by status, e.g. `{ active: 18, completed: 3 }`. */
  enrollments_by_status: Record<string, number>
  lesson_completions: number
  quiz_accuracy: number | null
  /** Distinct paying users behind this course's enrolled learners. */
  subscribers: number
  /** Those subscribers' subscriptions grouped by status, e.g. `{ active: 18, cancelled: 2, pending: 3 }`. */
  subscriptions_by_status: Record<string, number>
  /** Subscribers who signed up through a referral code. */
  referred_subscribers: number
  /**
   * Estimated, not billed. Each subscriber's plan price split evenly across the
   * distinct courses their learners are enrolled in — see CoursePerformanceController.
   */
  attributed_revenue_minor: number
  /** Attributed revenue from subscriptions not yet confirmed (status `pending`). */
  pending_revenue_minor: number
  /** The share of `attributed_revenue_minor` coming from referred subscribers. */
  referral_revenue_minor: number
  /** Referral commission already cleared, attributed to this course. */
  referral_commission_minor: number
  /** Referral commission still in 14-day escrow, attributed to this course. */
  pending_commission_minor: number
}

export interface CompleteResult {
  lesson_score: number
  xp_total: number
  streak: { count: number; state: string }
  badges_unlocked: { id: number; name: string }[] | string[]
  next_node: { lesson_id: number; unlocked: boolean } | null
  practice_mode?: boolean
  competitive_paused_until?: string | null
}

// ---- Gamification ----

export interface StreakInfo {
  count: number
  longest: number
  state: string
  frozen_until: string | null
}

export interface HeartsInfo {
  unlimited_hearts?: boolean
  current: number | null
  refills_at: string | null
  practice_mode?: boolean
  competitive_paused_until?: string | null
}

export type AdPlacement = 'post_lesson' | 'rewarded_heart'

export interface AdEligibility {
  eligible: boolean
  reason?: 'coppa' | 'unavailable'
  impression_id?: number
  ad_ref?: string
  video?: { url: string; duration_seconds: number } | null
}

export interface AdCompleteResult {
  shown: boolean
}

export interface EarnedBadge {
  code: string
  name: string
  description: string | null
  icon: string | null
  level: number | null
  earned_at: string | null
}

export interface LockedBadge {
  code: string
  name: string
  description: string | null
  icon: string | null
  level: number | null
}

export interface BadgesInfo {
  earned: EarnedBadge[]
  locked: LockedBadge[]
}

export interface AwardBadgeResult {
  code: string
  name: string
  earned_at: string | null
  already_earned: boolean
}

export interface LeagueStanding {
  league: { id: number; name: string; tier: number | string; week_start: string | null; members?: number; capacity?: number }
  rank: number | null
  weekly_xp: number | null
  learning_level?: LearningLevel
}

export interface LeaderboardRow {
  rank: number
  learner_id: number
  display_name: string | null
  weekly_xp: number
  learning_level?: LearningLevel | null
}

export interface TonePracticeInvitation {
  video_url?: string | null
  inviter_name: string
  lesson_title: string
  practice_text: string
  expires_at: string
  accepted: boolean
}

export interface PracticeContact {
  id: number
  name: string
  email: string
  relation: 'family' | 'school'
  role: string
}

export interface CoursePracticeInvitation {
  inviter_name: string
  lesson_id: number
  lesson_title: string
  course_title: string | null
  expires_at: string
  accepted: boolean
}

// ---- Referrals & payouts ----

export interface ReferralCode {
  code: string
  status: string
  share_url: string
  share_text: string
}

export interface CommissionStat {
  status: string
  c: number
  /** Sum of amount in minor units. */
  total: number
}

export interface ReferralSummary {
  code: string
  /** Count of referrals keyed by status, e.g. { pending: 2, verified: 1 }. */
  referrals: Record<string, number>
  /** Commission totals keyed by status. */
  commissions: Record<string, CommissionStat>
  /** Cleared commissions less requested, approved, and paid payouts. */
  available_minor: number
}

export interface ReferralActivation {
  sn: number
  activated_at: string | null
  code: string
  via_email: string | null
  via_phone: string | null
  status: 'pending' | 'active' | 'inactive'
}

export type ReferralActivationsPage = Paginated<ReferralActivation>

export interface ReferralActivationsQuery {
  search?: string
  per_page?: number
  page?: number
}

export type ReferralInvitationChannel = 'email' | 'phone'

export interface ReferralInvitation {
  id: number
  channel: ReferralInvitationChannel
  contact: string
  status: string
  sent_at?: string | null
}

export interface SendReferralInvitationInput {
  channel: ReferralInvitationChannel
  contact: string
  dial_code?: string
}

export type PayoutMethod = 'bank' | 'coins'

export interface Payout {
  id: number
  amount_minor: number
  method: PayoutMethod | string
  source: string
  status: string
  requested_at: string | null
  paid_at: string | null
}

export interface RequestPayoutInput {
  amount_minor: number
  method: PayoutMethod
}

// ---- School operations ----

export interface SchoolReferralSummary {
  code: string
  status: string
  share_url: string
  share_text: string
  referrals: Record<string, number>
  commissions: Record<string, CommissionStat>
  available_minor: number
  payouts: Payout[]
}

export interface TeacherCompensationMonth {
  period: string
  paying_student_count: number
  rate_minor: number
  amount_minor: number
}

export interface TeacherCompensationSummary {
  available_minor: number
  accrued_total_minor: number
  months: TeacherCompensationMonth[]
}

export interface RequestTeacherCompensationPayoutInput {
  amount_minor: number
}

export interface SchoolDashboard {
  organization: { id: number; name: string; status: string }
  classes: number
  students: number
  student_counts?: { total: number; in_classes: number; unassigned: number }
  seats: { purchased: number; filled: number }
  invoices: { unpaid: number; unpaid_minor: number }
  subscription: { status: string | null; last_payment_at: string | null }
  learning?: LearningStatistics & {
    top_students: (LearningStatistics & { id: number; name: string | null })[]
    top_classes: (LearningStatistics & { id: number; name: string })[]
  }
}

export interface LearningStatistics {
  lesson_targets: number
  lessons_completed: number
  completion_rate: number | null
  quiz_scored: number
  avg_quiz_score: number | null
  speaking_scored: number
  avg_speaking_score: number | null
}

export interface SeatAllocation {
  id: number
  total_purchased: number
  active_filled: number
  term_label: string | null
  expires_at: string | null
}

export interface SeatPricingBand {
  label: string
  registration_minor: number
  per_student_minor: number
}

export interface SeatInfo {
  total_purchased: number
  active_filled: number
  bands: SeatPricingBand[]
  allocations: SeatAllocation[]
}
export interface InactiveSeatReview {
  inactive_days: number
  learners: { learner_id: number; name: string; last_activity_at: string | null; added_at: string; classes: string[] }[]
}

export interface SchoolClassRow {
  id: number
  name: string
  level: string | null
  teacher: string | null
  students: number
}

export interface SchoolClassDetail {
  organization_id?: number
  teacher_user_id?: number | null
  capabilities?: { update: boolean; assign_teacher: boolean; create_assignment?: boolean }
  id: number
  name: string
  level: string | null
  teacher: string | null
  students: { learner_id: number; display_name: string | null }[]
}

export interface ClassCourseRow {
  id: number
  title: string
  description: string | null
  level_band: string | null
  language: string | null
  assigned: boolean
  is_published: boolean
}
export interface ClassCourseOutline {
  id: number; title: string
  levels: { id: number; title: string; lessons: { id: number; title: string; quizzes: { id: number; title: string }[] }[] }[]
}

export interface AddClassLearnerInput {
  learner_id: number
}

export interface AvailableClassLearner {
  id: number
  display_name: string
  level: string | null
  email: string | null
}

export interface InviteClassLearnerInput { name: string; email: string }
export interface InviteClassLearnerResult extends InviteClassLearnerInput {
  id: number
  expires_at: string
  delivery_status: 'queued' | 'not_configured'
}
export interface ClassLearnerInvitationRow {
  id: number
  name: string
  email: string
  sent_at: string
  expires_at: string
  status: 'pending' | 'expired'
}
export interface ClassLearnerInvitationInfo {
  name: string
  email: string
  class_name: string
  organization_name: string
  expires_at: string
  status: 'pending' | 'accepted' | 'expired'
  existing_user: boolean
  existing_account_name: string | null
}
export interface AcceptClassLearnerInvitationResult {
  class_id: number
  class_name: string
  organization_name: string
  status: 'accepted'
}

export interface AddClassLearnerResult {
  learner_id: number
  display_name: string
  courses_enrolled: number
}

export interface ClassAnalyticsStudent {
  learner_id: number
  display_name: string | null
  lessons_completed: number
  avg_score: number | null
  quiz_total: number
  quiz_correct: number
  quiz_accuracy: number | null
  speaking_count: number
  assignments_submitted: number
  assignments_passed: number
}

export interface ClassAnalytics {
  class: { id: number; name: string }
  students: ClassAnalyticsStudent[]
}

export interface SchoolInvoice {
  id: number
  type: string
  amount_minor: number
  lines?: { description: string; amount_minor: number }[] | null
  status: string
  payment_gateway?: 'monnify' | 'paystack' | 'flutterwave' | null
  checkout_started?: boolean
  checkout_url?: string | null
  issued_at: string | null
  paid_at: string | null
  has_pdf: boolean
}

export interface PayInvoiceResult {
  settled?: boolean
  invoice_id: number
  payment_reference: string
  checkout_url: string | null
}

export interface InvoiceConfirmation {
  id: number
  status: string
  verification: 'success' | 'pending' | 'failed' | 'needs_review'
  amount_minor: number
  payment_gateway: string | null
  payment_reference: string
  issued_at: string | null
  paid_at: string | null
}

export interface RosterImportResult {
  created: number
  matched?: number
  errors: { row: number; error: string }[]
}

export interface PurchaseSeatsInput {
  quantity: number
  term_label?: string
  auto_renew?: boolean
  include_registration?: boolean
}

export interface PurchaseSeatsResult {
  allocation_id: number
  quantity: number
  band: string
  per_student_minor: number
  seats_subtotal_minor: number
  registration_minor: number
  vat_minor: number
  amount_minor: number
  invoice_id: number
}

export interface CreateClassInput {
  name: string
  level?: string
  teacher_user_id?: number
}

export interface SchoolTeacher {
  id: number
  name: string
}

export interface ClassAssignmentRow {
  id: number
  title: string
  due_at: string | null
  coin_reward: number
  total_students: number
  submitted_count: number
  graded_count: number
  linked_lesson_id?: number | null
}
export interface ClassAssignmentLessonOption { id: number; title: string; course_title: string }
export interface ClassQuizReportRow {
  quiz_id: number; title: string; lesson_id: number; attempts: number; average_score: number | null
  most_missed: { question_id: number; prompt: string; wrong_count: number }[]
}
export interface ClassQuizAttemptDetail {
  id: number; learner: string; quiz_title: string; score: number | null; completed_at: string | null
  questions: { id: number; prompt: string; given_answer: string | null; is_correct: boolean | null; correct_options: string[] }[]
}

export interface ClassCompletionRow {
  learner_id: number
  display_name: string | null
  submitted: number
  total: number
  rate: number | null
}

export interface ClassAssignmentRosterEntry {
  media_type?: string | null
  text_body?: string | null
  parent_review_status?: string | null
  learner_id: number
  display_name: string | null
  submission_id: number | null
  status: 'submitted' | 'graded' | null
  passed: boolean | null
  score: number | null
  feedback: string | null
  submitted_at: string | null
  graded_at: string | null
  media_url: string | null
}

export interface ClassAssignmentDetail {
  can_grade?: boolean
  id: number
  title: string
  instructions: string | null
  due_at: string | null
  coin_reward: number
  linked_lesson_id?: number | null
  roster: ClassAssignmentRosterEntry[]
}

export interface CreateClassAssignmentInput {
  title: string
  instructions?: string
  due_at?: string
  coin_reward?: number
  linked_lesson_id?: number
}

export interface GradeSubmissionInput {
  passed: boolean
  score?: number
  feedback?: string
}

export interface GradeSubmissionResult {
  submission_id: number
  status: string
  passed: boolean
  coins_released: number
}

// ---- Super admin ----

export interface AdminMetrics {
  users: number
  users_by_type: { school: number; institution?: number; teacher?: number; family: number; single: number }
  organizations: Record<string, number>
  subscriptions: Record<string, number>
  revenue_minor: number
  languages: number
  revenue_channels?: Record<string, number>
  language_analytics?: { id: number; name: string; active: boolean; learners: number; lessons_completed: number; quizzes_scored: number; avg_quiz_score: number | null }[]
  ai_analytics?: { enabled: boolean; scoring_status: string; submissions: number; scored: number; needs_review: number; avg_stored_score: number | null }
}

export interface BillingHealth {
  telco: { attempts: number; success: number; success_rate: number | null }
  funding: Record<string, number>
  subscriptions: Record<string, number>
}

export interface Settlements {
  commissions: Record<string, CommissionStat>
  payouts: Record<string, CommissionStat>
  telco_revenue_minor: number
  clawback: { pending_count: number; pending_minor: number }
  referral_commission_bps?: number
  daily_telco?: { timezone: string; days: { date: string; attempts: number; success: number; success_rate: number | null }[] }
  telco_share?: { status: string; platform_bps: number | null; platform_minor: number | null }
}

export interface AdminOrg {
  id: number
  name: string
  type: string
  status: string
  members: number
  classes: number
}

export interface AdminOrgList extends Paginated<AdminOrg> {
  /** Distinct org types, for the filter dropdown. */
  types: string[]
}

export interface AdminOrgQuery {
  q?: string
  type?: string
  status?: string
  page?: number
}

// ---- Adverts (banner-ad placements) ----

export type AdvertPosition = 'leaderboard' | 'inline' | 'profile_data_topup'

/** Publicly-served creative for a position — null when nothing is active. */
export interface ActiveAdvert {
  id: number
  image_url: string
  target_url: string
  position: AdvertPosition
  size: string | null
}

export interface AdvertPlacement {
  id: number
  name: string
  position: AdvertPosition
  size: string | null
  media_asset_id: number
  image_url: string
  target_url: string
  is_active: boolean
  activated_at: string | null
  starts_at: string | null
  ends_at: string | null
  impressions_count: number
  clicks_count: number
  created_at: string | null
}

export type AdminAdvertPlacementList = Paginated<AdvertPlacement>

export interface AdminAdvertPlacementQuery {
  position?: AdvertPosition
  is_active?: boolean
  page?: number
}

export interface CreateAdvertPlacementInput {
  name: string
  position: AdvertPosition
  size?: string
  media_asset_id: number
  target_url: string
  is_active?: boolean
  starts_at?: string
  ends_at?: string
}

export type UpdateAdvertPlacementInput = Partial<CreateAdvertPlacementInput>

export interface AdminOrgMember {
  id: number
  name: string
  email: string
  role: string
  status: string
}

export interface AdminOrgInvoice {
  id: number
  type: string
  amount_minor: number
  status: string
  issued_at: string | null
}

export interface AdminOrgClass {
  id: number
  name: string
  level: string | null
  students: number
}

export interface AdminOrgReferral {
  id: number
  code: string
  kind: string
  status: string
  created_at: string | null
}

export interface AdminOrgAuditEntry {
  id: number
  action: string
  actor: string | null
  ip: string | null
  created_at: string | null
}

/** Full drill-down for a single organization (GET /admin/organizations/{id}). */
export interface AdminOrgDetail {
  id: number
  name: string
  type: string
  slug: string
  status: string
  contact_email: string | null
  domain: string | null
  domain_verified_at: string | null
  cac_number: string | null
  address: string | null
  created_at: string | null
  counts: { members: number; classes: number; families: number; learners: number }
  seats: { purchased: number; filled: number }
  members: AdminOrgMember[]
  invoices: AdminOrgInvoice[]
  classes: AdminOrgClass[]
  referrals: AdminOrgReferral[]
  audit: AdminOrgAuditEntry[]
}

/** Payload for POST /admin/organizations/{id}/invite-admin. */
export interface InviteOrgAdminInput {
  first_name: string
  last_name: string
  email: string
}

export type OrgStatus = 'pending' | 'active' | 'suspended' | 'inactive'

export interface CreateOrgInput {
  name: string
  type?: string
  contact_email?: string
  domain?: string
  cac_number?: string
  address?: string
  status?: OrgStatus
}

export type UpdateOrgInput = Partial<Omit<CreateOrgInput, 'status'>>

// ---- Admin: plan pricing ----

export interface AdminPlan {
  id: number
  code: string
  name: string
  price_minor: number
  currency: string
  interval: string
  audience: string | null
  max_profiles: number | null
  features: Record<string, boolean | number | string> | null
  editable_flags: string[]
  intervals: string[]
  audiences: string[]
}

export interface UpdatePlanInput {
  name?: string
  price_minor?: number
  interval?: string
  audience?: string | null
  max_profiles?: number | null
  features?: Record<string, boolean>
}

export interface CreatePlanInput {
  code: string
  name: string
  price_minor: number
  interval: string
  audience?: string | null
  max_profiles?: number | null
  features?: Record<string, boolean>
}

// ---- Admin: language control ----

export interface AdminLanguage {
  id: number
  code: string
  name: string
  script: string
  rtl: boolean
  is_active: boolean
  position: number
  courses_total: number
  courses_published: number
}

// ---- Support tickets ----

export interface SupportMessage {
  id: number
  body: string
  is_staff: boolean
  author: string | null
  created_at: string | null
}

export interface SupportTicket {
  id: number
  subject: string
  category: string | null
  message: string | null
  status: string
  priority: string
  channel?: string
  email?: string | null
  requester?: string | null
  assignee?: string | null
  assigned_to?: number | null
  response: string | null
  resolved_at?: string | null
  created_at: string | null
  messages?: SupportMessage[]
}

export interface SupportAssignee {
  id: number
  name: string
}

export interface AdminTicketsPage extends Paginated<SupportTicket> {
  open_count: number
  assignees: SupportAssignee[]
}

export interface AdminTicketsQuery {
  status?: string
  q?: string
  page?: number
}

export interface CreateTicketInput {
  subject: string
  category?: string
  message: string
}

export interface UpdateTicketInput {
  status?: string
  priority?: string
  assigned_to?: number | null
  response?: string | null
}

// ---- Admin: fraud review ----

export interface FlaggedReferral {
  id: number
  code: string
  kind: string
  status: string
  owner: { type: 'user' | 'organization'; id: number; name: string | null }
  referrals_total: number
  referrals_24h: number
  updated_at: string | null
}

export interface AdminReferralCodeRow {
  sn: number
  id: number
  code: string
  owner: { type: 'user' | 'organization'; id: number; name: string | null }
  status: string
  count_activated: number
  via_email: number
  via_phone: number
  active_count: number
  inactive_count: number
}

export type AdminReferralCodesPage = Paginated<AdminReferralCodeRow>

export interface AdminReferralCodesQuery {
  search?: string
  per_page?: number
  page?: number
}

// ---- Admin: system settings ----

export type SettingType = 'int' | 'bool' | 'string'
export type SettingValue = number | boolean | string

export interface SettingItem {
  key: string
  label: string
  help: string | null
  type: SettingType
  min: number | null
  max: number | null
  value: SettingValue
}

export interface SettingGroup {
  key: string
  label: string
  settings: SettingItem[]
}

export interface SettingsResponse {
  groups: SettingGroup[]
}

// ---- Admin: audit log ----

export interface AuditLogRow {
  id: number
  action: string
  actor: { id: number; name: string; email: string } | null
  subject: { type: string; id: number | null } | null
  ip: string | null
  before: Record<string, unknown> | null
  after: Record<string, unknown> | null
  created_at: string | null
}

export interface AuditLogPage extends Paginated<AuditLogRow> {
  /** Distinct action names, for the filter dropdown. */
  actions: string[]
}

export interface AuditLogQuery {
  action?: string
  q?: string
  from?: string
  to?: string
  page?: number
}

// ---- Admin: payment gateways ----

export interface GatewayRequirement {
  label: string
  env: string
  set: boolean
}

export interface GatewayProvider {
  key: string
  label: string
  configured: boolean
  is_default: boolean
  webhook_url: string
  requirements: GatewayRequirement[]
  environment?: 'sandbox' | 'live'
  enabled?: boolean
  bills_enabled?: boolean
}

/**
 * Airtime (VAS) billing via the operator SDP. Not a card gateway, so it has no
 * `is_default` and no test-connection endpoint — only a live/simulated state.
 */
export interface TelcoGatewayStatus {
  label: string
  /** TELCO_SDP_LIVE — when false, charges are simulated and no OTP SMS is sent. */
  live: boolean
  configured: boolean
  webhook_url: string
  requirements: GatewayRequirement[]
}

export interface GatewayStatus {
  /** PAYMENT_GATEWAY_LIVE — whether outbound checkout calls are enabled. */
  live: boolean
  default: string
  data_default_provider: 'monnify' | 'flutterwave'
  subscription_default_provider: 'monnify' | 'paystack' | 'flutterwave'
  providers: GatewayProvider[]
  telco: TelcoGatewayStatus
}

export interface GatewayTestResult {
  ok: boolean
  message: string
}

export interface MonnifyConfigurationInput {
  live: boolean
  environment: 'sandbox' | 'live'
  api_key?: string
  secret?: string
  contract_code?: string
}

export interface FlutterwaveConfigurationInput {
  enabled: boolean
  bills_enabled: boolean
  public_key?: string
  secret?: string
  encryption_key?: string
  secret_hash?: string
}

export interface EmailConfiguration {
  mailer: 'smtp' | 'log'
  host: string
  port: number
  scheme: 'smtp' | 'smtps' | null
  username: string | null
  password_set: boolean
  from_address: string
  from_name: string
  delivery_enabled: boolean
  queue_connection: string
  pending_jobs: number
  failed_jobs: number
}

export interface EmailConfigurationInput {
  mailer: 'smtp' | 'log'
  host: string
  port: number
  scheme: 'smtp' | 'smtps' | null
  username: string
  password?: string
  from_address: string
  from_name: string
}

// ---- Admin: income report ----

export interface IncomeChannel {
  key: string
  label: string
  /** month (YYYY-MM) → amount in minor units. */
  by_month: Record<string, number>
  gross: number
  refunds: number
  net: number
}

export interface IncomeReport {
  from: string
  to: string
  months: string[]
  channels: IncomeChannel[]
  totals: { by_month: Record<string, number>; gross: number; refunds: number; net: number }
}

export interface IncomeReportQuery {
  from?: string
  to?: string
}

export interface ReportSeries {
  key: string
  label: string
  by_month: Record<string, number>
  total: number
}

export interface GrowthReport {
  from: string
  to: string
  months: string[]
  series: ReportSeries[]
  totals: { users: number; organizations: number }
}

export interface SubscriptionsReport {
  from: string
  to: string
  months: string[]
  new: ReportSeries
  by_status: Record<string, number>
  active: number
  total: number
}

export interface SubscriptionRecord {
  id: number
  user_id: number
  name: string
  email: string
  phone: string | null
  account_status: string
  subscription_plan: string | null
  subscription_status: string
  subscription_start: string | null
  subscription_expiry: string | null
  payment_status: string
}

export interface SubscriptionRecordsQuery {
  q?: string
  status?: string
  page?: number
}

export interface ReferralsReport {
  from: string
  to: string
  months: string[]
  new: ReportSeries
  referrals_by_status: Record<string, number>
  commissions_by_status: Record<string, { count: number; total_minor: number }>
}

export interface OrgActivityReport {
  from: string
  to: string
  months: string[]
  new: ReportSeries
  by_status: Record<string, number>
  totals: { organizations: number; classes: number; students: number }
}

// ---- Admin: email (campaigns, contacts, log) ----

export interface EmailCampaignRow {
  id: number
  subject: string
  content_mode: 'markdown' | 'html'
  audience_type: 'user_segment' | 'contact_list'
  status: string
  scheduled_at: string | null
  recipients_count: number
  sent_count: number
  failed_count: number
  sent_at: string | null
  created_at: string | null
}

export interface EmailCampaignDetail extends EmailCampaignRow {
  body: string
  html_body: string | null
  preview_html: string
  audience: Record<string, unknown> | null
  recipients_by_status: Record<string, number>
}

export interface CreateCampaignInput {
  subject: string
  body: string
  content_mode: 'markdown' | 'html'
  html_body?: string | null
  audience_type: 'user_segment' | 'contact_list'
  audience?: Record<string, unknown>
}

export interface CampaignRecipientRow {
  id: number
  email: string
  status: string
}

export interface ContactListRow {
  id: number
  name: string
  description: string | null
  contacts: number
  subscribed: number
  created_at: string | null
}

export interface ContactRow {
  id: number
  email: string
  name: string | null
  status: string
  source: string | null
}

export interface ContactListDetail extends Paginated<ContactRow> {
  data: ContactRow[]
  list: { id: number; name: string; description: string | null }
}

export interface ImportPreview {
  counts: { total: number; valid: number; duplicate: number; invalid: number; suppressed: number }
  valid: { email: string; name: string | null }[]
}

export interface UploadBatchRow {
  id: number
  imported: number
  skipped: number
  status: string
  created_at: string | null
}

export interface EmailLogRow {
  id: number
  to_email: string
  type: string
  source: string | null
  subject: string | null
  status: string
  sent_at: string | null
  created_at: string | null
}

export interface EmailLogPage extends Paginated<EmailLogRow> {
  sources: string[]
}

export interface EmailLogQuery {
  q?: string
  type?: string
  status?: string
  source?: string
  from?: string
  to?: string
  page?: number
}

export interface EmailTemplateSummary {
  key: string
  label: string
  category: string
  trigger: string
  customizable: boolean
  customized: boolean
}

export interface EmailTemplatePreview {
  key: string
  subject: string
  html: string
}

export interface EmailTemplateContent {
  subject: string
  content_mode: 'structured' | 'html'
  include_branding: boolean
  greeting: string | null
  body: string
  html_body: string | null
  action_text: string | null
  action_url: string | null
}

export interface EmailBranding {
  enabled: boolean
  header_enabled: boolean
  footer_enabled: boolean
  header_html: string
  footer_html: string
  preview_html: string
}

export type EmailBrandingInput = Omit<EmailBranding, 'preview_html'>

export interface EmailTemplateOverrideContent extends EmailTemplateContent {
  updated_at: string | null
}

export interface EmailTemplateDetail {
  key: string
  label: string
  category: string
  trigger: string
  customizable: boolean
  placeholders: Record<string, string>
  default: EmailTemplateContent | null
  override: EmailTemplateOverrideContent | null
}

export interface RenewalsReport {
  from: string
  to: string
  months: string[]
  count: ReportSeries
  revenue: ReportSeries
  by_method: Record<string, number>
  reminders: { reminded: number; total: number }
}

// ---- Admin: payouts ----

export interface AdminPayout {
  id: number
  amount_minor: number
  method: string
  source: string
  status: string
  requested_at: string | null
  paid_at: string | null
  approved_by: number | null
  beneficiary: { type: 'user' | 'organization'; id: number; name: string | null }
}

export interface AdminPayoutsQuery {
  status?: string
  page?: number
}

// ---- Admin: users & roles ----

export type UserStatus = 'active' | 'suspended'

export interface AdminUserOrg {
  id: number
  name: string | null
  role: string
  status: string
}

export interface AdminUserRow {
  account_type?: 'single' | 'family' | 'school' | 'institution' | 'teacher'
  id: number
  name: string
  email: string
  phone: string | null
  status: string
  roles: Role[]
  email_verified: boolean
  created_at: string | null
  last_login_at: string | null
  organizations: AdminUserOrg[]
}

export interface AdminUserReferralActivation {
  referred_name: string | null
  email: string | null
  phone: string | null
  channel: 'email' | 'phone' | null
  signed_up_at: string | null
  activated_at: string | null
  status: 'pending' | 'active' | 'inactive'
  commission_minor: number
}

export interface AdminUserReferrals {
  as_referrer: {
    code: string | null
    total_referred: number
    total_qualified: number
    commission_cleared_minor: number
    activations: AdminUserReferralActivation[]
  }
  as_referred: {
    code: string | null
    referrer_name: string | null
    channel: 'email' | 'phone' | null
    signed_up_at: string | null
    activated_at: string | null
    status: string
  } | null
}

export interface Paginated<T> {
  data: T[]
  meta: { current_page: number; last_page: number; per_page: number; total: number }
}

export interface AdminUsersQuery {
  q?: string
  role?: string
  status?: string
  type?: 'single' | 'family' | 'school' | 'institution' | 'teacher'
  organization_id?: number
  page?: number
}

export interface CreateAdminUserInput {
  first_name: string
  last_name: string
  email: string
  username?: string
  phone?: string
  locale?: string
  status?: 'active' | 'suspended'
  role: Role
  organization_id?: number
}

export interface AssignRoleInput {
  role: Role
  action: 'assign' | 'revoke'
}

/** GET /admin/roles — permission-matrix data. */
export interface PermissionGroup {
  group: string
  permissions: string[]
}

export interface RolesMatrix {
  roles: Role[]
  groups: PermissionGroup[]
  /** role name → list of permission names it holds. */
  matrix: Record<string, string[]>
}

export type PromoTarget = 'all' | 'school_registration' | 'school_subscription' | 'individual_subscription'

export interface CreatePromoInput {
  target?: PromoTarget
  code: string
  discount_type: 'percent' | 'fixed'
  value: number
  applicable_tier?: string
  valid_from?: string
  valid_to?: string
  max_redemptions?: number
}

export interface CreateSchoolLeadInput {
  school_name: string
  contact_name: string
  email: string
  phone?: string
  school_size?: string
  city?: string
  notes?: string
}

export interface SchoolLead {
  id: number
  school_name: string
  contact_name: string
  email: string
  phone: string | null
  school_size: string | null
  city: string | null
  notes: string | null
  status: string
  created_at: string | null
}

export interface PromoCode {
  target?: PromoTarget
  id: number
  code: string
  discount_type: 'percent' | 'fixed'
  value: number
  applicable_tier: string | null
  valid_from: string | null
  valid_to: string | null
  max_redemptions: number | null
  redeemed_count: number
  status: string
  redemptions_count: number
  created_at: string | null
}

/** Response from GET /config — launch-time bootstrap (public). */
export interface AppConfig {
  streak_shield_price_coins?: number
  language_vote_options?: string[]
  learning_goals?: LearningGoal[]
  learning_goal_question?: string
  min_supported_version: { ios: string | null; android: string | null }
  /** Age below which a learner needs verifiable parental consent (admin-set). */
  digital_age: number
  feature_flags: Record<string, unknown>
  cdn_base: string | null
  languages: AppLanguage[]
}

// ---- request payloads ----

export interface LoginInput {
  /** Email OR username. */
  login: string
  password: string
  class_invitation_token?: string
}

export interface RegisterInput extends SignupDiscoveryInput {
  first_name: string
  last_name: string
  email: string
  phone: string
  /** Country calling code for the phone, e.g. "+234". */
  dial_code?: string
  password: string
  password_confirmation: string
  username?: string
  /** Public signup choice; parent/learner support legacy and invitation flows. */
  account_type?: 'individual' | 'family' | 'teacher' | 'school' | 'educator_school' | 'institution' | 'parent' | 'learner'
  organization_name?: string
  family_name?: string
  date_of_birth?: string
  referral_code?: string
  class_invitation_token?: string
}

export interface GoogleAuthInput extends SignupDiscoveryInput {
  id_token: string
  account_type?: 'individual' | 'family' | 'teacher' | 'school' | 'educator_school' | 'institution'
  organization_name?: string
  phone?: string
  dial_code?: string
  date_of_birth?: string
  referral_code?: string
}

/* ── Language & Culture competition ─────────────────────────────────────── */

export type CompetitionCategory = 'school_play' | 'diaspora_folklore'
export type CompetitionStatus = 'draft' | 'open' | 'voting' | 'closed'

export interface CompetitionSummary {
  id: number
  title: string
  slug: string
  season: number
  status: CompetitionStatus
  entries_count: number
  submissions_close_at: string | null
  entries_open_at: string | null
  judging_starts_at: string | null
  judging_closes_at: string | null
  voting_closes_at: string | null
  min_activity_days: number
  accepting_entries: boolean
  accepting_votes: boolean
}

export interface CompetitionEntry {
  id: number
  category: CompetitionCategory
  title: string
  synopsis: string | null
  status: string
  votes_count: number
  award_rank: number | null
  entrant: string | null
  language: string | null
}

export interface CompetitionDetail extends CompetitionSummary {
  description: string | null
  rules: string | null
  prizes: string | null
  eligibility: string | null
  voted_categories: CompetitionCategory[]
  can_enter: boolean
  entries: CompetitionEntry[]
}

export interface SubmitEntryInput {
  category: CompetitionCategory
  title: string
  synopsis?: string
  language_id?: number
  organization_id?: number
  learner_profile_id?: number
  guardian_consent?: boolean
}

export interface MyCompetitionEntry {
  id: number
  competition_id: number
  competition: string
  season: number
  category: CompetitionCategory
  title: string
  status: string
  votes_count: number
  award_rank: number | null
  guardian_approved_at: string | null
}

/** Admin (organiser) view of a competition — carries the status option list. */
export interface AdminCompetition {
  id: number
  title: string
  slug: string
  season: number
  description: string | null
  rules: string | null
  prizes: string | null
  eligibility: string | null
  status: CompetitionStatus
  statuses: CompetitionStatus[]
  submissions_close_at: string | null
  entries_open_at: string | null
  judging_starts_at: string | null
  judging_closes_at: string | null
  voting_closes_at: string | null
  min_activity_days: number
  entries_count: number
}

export interface CreateCompetitionInput {
  title: string
  season: number
  description?: string
  rules?: string
  prizes?: string
  eligibility?: string
  entries_open_at?: string | null
  submissions_close_at?: string | null
  voting_closes_at?: string | null
  judging_starts_at?: string | null
  judging_closes_at?: string | null
  min_activity_days?: number
}

export type EntryModeration = 'approved' | 'rejected' | 'disqualified'

export interface AdminCompetitionEntry {
  id: number
  category: CompetitionCategory
  title: string
  synopsis: string | null
  status: string
  votes_count: number
  award_rank: number | null
  entrant: string | null
  language: string | null
  submitted_at: string | null
}

export interface AdminCompetitionDetail extends AdminCompetition {
  entries: AdminCompetitionEntry[]
}

/* ── Public marketing pricing ───────────────────────────────────────────── */

export interface PricingConsumerPlan {
  code: string
  name: string
  audience: 'individual' | 'family' | null
  price_minor: number
  currency: string
  interval: string
  max_profiles: number | null
  features: {
    ads: boolean
    offline_download: boolean
    unlimited_hearts: boolean
    family_dashboard: boolean
  }
}

export interface PricingBand {
  label: string
  registration_minor: number
  per_student_minor: number
}

export interface PricingInfo {
  free: { name: string; blurb: string }
  consumer: PricingConsumerPlan[]
  school: { term_months: number; bands: PricingBand[] }
}

export interface DataSalesQuery { from?: string; to?: string; status?: string; q?: string; page?: number }
export interface DataSaleRow { id: number; buyer: string | null; network: string; plan: string | null; amount_minor: number; status: string; recipient_last4: string; reference: string | null; created_at: string | null; paid_at: string | null }
export interface DataSalesReport {
  summary: { purchases: number; successful: number; delivered_sales_minor: number; verified_payments_minor: number; awaiting_payment: number; processing: number; needs_attention: number; payment_failed: number }
  statuses: Record<string, number>
  networks: { network: string; purchases: number; successful: number; sales_minor: number }[]
  daily: { date: string; purchases: number; sales_minor: number }[]
  data: DataSaleRow[]
  meta: { current_page: number; last_page: number; total: number }
}
