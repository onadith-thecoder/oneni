import { lazy } from 'react'
import { Routes, Route } from 'react-router-dom'
import Layout from './components/Layout.jsx'
import RequireAuth from './components/RequireAuth.jsx'
import RequireRole from './components/RequireRole.jsx'
import { appPages } from './lib/nav.js'
const About = lazy(() => import('./pages/About.jsx'))
const AccountStatus = lazy(() => import('./pages/AccountStatus.jsx'))
const AppHome = lazy(() => import('./pages/AppHome.jsx'))
const ComingSoon = lazy(() => import('./pages/ComingSoon.jsx'))
const Contact = lazy(() => import('./pages/Contact.jsx'))
const ContactRequests = lazy(() => import('./pages/ContactRequests.jsx'))
const PublicDashboard = lazy(() => import('./pages/PublicDashboard.jsx'))
const PublicPostPage = lazy(() => import('./pages/PublicPostPage.jsx'))
const Developer = lazy(() => import('./pages/Developer.jsx'))
const AdminNews = lazy(() => import('./pages/admin/News.jsx'))
const AdminReports = lazy(() => import('./pages/admin/Reports.jsx'))
const AdminReviews = lazy(() => import('./pages/admin/Reviews.jsx'))
const AdminUsers = lazy(() => import('./pages/admin/Users.jsx'))
const AdminVerifications = lazy(() => import('./pages/admin/Verifications.jsx'))
const ReviewApplicant = lazy(() => import('./pages/admin/ReviewApplicant.jsx'))
const EditPost = lazy(() => import('./pages/EditPost.jsx'))
const EmailVerified = lazy(() => import('./pages/EmailVerified.jsx'))
const ForgotPassword = lazy(() => import('./pages/ForgotPassword.jsx'))
const GuardianConsent = lazy(() => import('./pages/GuardianConsent.jsx'))
const Design = lazy(() => import('./pages/Design.jsx'))
import Home from './pages/Home.jsx'
const Login = lazy(() => import('./pages/Login.jsx'))
const NewPost = lazy(() => import('./pages/NewPost.jsx'))
const PostPage = lazy(() => import('./pages/PostPage.jsx'))
const MyAccount = lazy(() => import('./pages/MyAccount.jsx'))
const News = lazy(() => import('./pages/News.jsx'))
const NewsDetail = lazy(() => import('./pages/NewsDetail.jsx'))
import NotFound from './pages/NotFound.jsx'
const Privacy = lazy(() => import('./pages/Privacy.jsx'))
const Register = lazy(() => import('./pages/Register.jsx'))
const ResetPassword = lazy(() => import('./pages/ResetPassword.jsx'))
const ReviewPlatform = lazy(() => import('./pages/ReviewPlatform.jsx'))
const RoomPage = lazy(() => import('./pages/RoomPage.jsx'))
const Rooms = lazy(() => import('./pages/Rooms.jsx'))
const Vision = lazy(() => import('./pages/Vision.jsx'))

// Pages that are built so far. Everything else in appPages still shows the placeholder.
const pageElements = {
  status: <AccountStatus />,
  rooms: <Rooms />,
  public: <PublicDashboard />,
  'contact-requests': <ContactRequests />,
  review: <ReviewPlatform />,
  account: <MyAccount />,
  'admin/verifications': <AdminVerifications />,
  'admin/users': <AdminUsers />,
  'admin/reports': <AdminReports />,
  'admin/reviews': <AdminReviews />,
  'admin/news': <AdminNews />,
}

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<Home />} />
        <Route path="about" element={<About />} />
        <Route path="vision" element={<Vision />} />
        <Route path="news" element={<News />} />
        <Route path="news/:id" element={<NewsDetail />} />
        <Route path="developer" element={<Developer />} />
        <Route path="contact" element={<Contact />} />
        <Route path="privacy" element={<Privacy />} />
        <Route path="login" element={<Login />} />
        <Route path="register" element={<Register />} />
        <Route path="guardian-consent" element={<GuardianConsent />} />
        <Route path="forgot-password" element={<ForgotPassword />} />
        <Route path="reset-password" element={<ResetPassword />} />
        <Route path="reset-password/:token" element={<ResetPassword />} />
        <Route path="email-verified" element={<EmailVerified />} />
        {import.meta.env.DEV && <Route path="design" element={<Design />} />}

        <Route path="app" element={<RequireAuth />}>
          <Route index element={<AppHome />} />
          {appPages.map((p) => (
            <Route
              key={p.path}
              path={p.path}
              element={
                <RequireRole roles={p.roles} approvedOnly={p.approvedOnly}>
                  {pageElements[p.path] ?? <ComingSoon title={p.label} phase={p.phase} />}
                </RequireRole>
              }
            />
          ))}
          <Route path="rooms/:roomId" element={<RequireRole roles={['supervisor', 'student']} approvedOnly><RoomPage /></RequireRole>} />
          <Route path="rooms/:roomId/posts/new" element={<RequireRole roles={['student']} approvedOnly><NewPost /></RequireRole>} />
          <Route path="posts/:postId" element={<RequireRole roles={['supervisor', 'student']} approvedOnly><PostPage /></RequireRole>} />
          <Route path="public/:postId" element={<RequireRole roles={['supervisor', 'student', 'industry_expert']} approvedOnly><PublicPostPage /></RequireRole>} />
          <Route path="admin/verifications/:userId" element={<RequireRole roles={['admin']} approvedOnly><ReviewApplicant /></RequireRole>} />
          <Route path="posts/:postId/edit" element={<RequireRole roles={['student']} approvedOnly><EditPost /></RequireRole>} />
        </Route>

        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  )
}
